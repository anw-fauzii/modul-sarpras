<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Inventaris\BulkActionAsetRequest;
use App\Http\Requests\Admin\Inventaris\StoreAsetRequest;
use App\Http\Requests\Admin\Inventaris\UpdateAsetRequest;
use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Inventaris\RiwayatAset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Gedung;
use App\Models\Admin\Master\Kategori;
use App\Models\Admin\Master\Ruangan;
use App\Models\User;
use App\Policies\Admin\Inventaris\AsetPolicy;
use App\Services\Admin\Inventaris\AsetService;
use App\Support\SqidCodec;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AsetBlueprintTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_aset_model_uses_sqid_formats_code_and_defines_relations(): void
    {
        $aset = new Aset([
            'kondisi' => Aset::KONDISI_RUSAK_RINGAN,
            'status' => Aset::STATUS_PERBAIKAN,
        ]);
        $aset->id = 77;

        $expectedSqid = SqidCodec::encode(77);

        $this->assertSame($expectedSqid, $aset->getRouteKey());
        $this->assertSame($expectedSqid, $aset->sqid);
        $this->assertStringContainsString($expectedSqid, route('admin.inventaris.aset.edit', $aset));
        $this->assertSame('BRG-001.2026.0001', Aset::formatKodeInventaris(' brg-001 ', 2026, 1));
        $this->assertSame('BRG-001.2026.0025', Aset::formatKodeInventaris('BRG-001', 2026, 25));
        $this->assertSame('Rusak Ringan', $aset->kondisi_label);
        $this->assertSame('Perbaikan', $aset->status_label);

        $this->assertInstanceOf(BelongsTo::class, $aset->dataBarang());
        $this->assertInstanceOf(BelongsTo::class, $aset->ruangan());
        $this->assertInstanceOf(HasMany::class, (new DataBarang)->asets());
        $this->assertInstanceOf(HasMany::class, (new Ruangan)->asets());

        $this->expectException(HttpException::class);

        try {
            $aset->resolveRouteBinding('invalid-aset-sqid!');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_aset_service_computes_next_sequential_number_per_barang_and_year(): void
    {
        $this->assertSame(1, AsetService::nextSequenceFromExistingCodes([], 'KRS-001.2026.'));

        $existing = [
            'KRS-001.2026.0001',
            'krs-001.2026.0009',
            'KRS-001.2026.0010',
            'KRS-001.2025.0099',
            'KRS-002.2026.0500',
            'KRS-001.2026.CUSTOM',
        ];

        $next = AsetService::nextSequenceFromExistingCodes($existing, 'KRS-001.2026.');

        $this->assertSame(11, $next);
        $this->assertSame('KRS-001.2026.0011', Aset::formatKodeInventaris('KRS-001', 2026, $next));

        $service = new AsetService;
        $this->assertFalse($service->hasActiveFilter([]));
        $this->assertFalse($service->hasActiveFilter(['ruangan_id' => '', 'kondisi' => null]));
        $this->assertTrue($service->hasActiveFilter(['ruangan_id' => '9']));
        $this->assertTrue($service->hasActiveFilter(['kondisi' => Aset::KONDISI_RUSAK_BERAT]));
    }

    public function test_aset_policy_is_registered_and_enforces_super_admin_role(): void
    {
        $this->assertInstanceOf(AsetPolicy::class, Gate::getPolicyFor(Aset::class));

        $aset = new Aset;
        $aset->id = 1;

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Aset::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $aset));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Aset::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $aset));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('bulkUpdate', Aset::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $aset));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', Aset::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('view', $aset));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', Aset::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $aset));
        $this->assertFalse(Gate::forUser($regularUser)->allows('bulkUpdate', Aset::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $aset));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreAsetRequest::create('/admin/inventaris/aset', 'POST', [
            'data_barang_id' => SqidCodec::encode(1),
            'ruangan_id' => SqidCodec::encode(2),
            'kondisi' => Aset::KONDISI_BAIK,
            'status' => Aset::STATUS_AKTIF,
            'keterangan' => '   ',
        ]);

        $prepareStore = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareStore->invoke($storeRequest);

        $this->assertSame(1, $storeRequest->input('data_barang_id'));
        $this->assertSame(2, $storeRequest->input('ruangan_id'));
        $this->assertSame((int) now()->year, $storeRequest->input('tahun'));
        $this->assertSame(1, $storeRequest->input('jumlah_unit'));
        $this->assertNull($storeRequest->input('keterangan'));

        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('data_barang_id', $storeRules);
        $this->assertArrayHasKey('ruangan_id', $storeRules);
        $this->assertArrayHasKey('tahun', $storeRules);
        $this->assertArrayHasKey('jumlah_unit', $storeRules);
        $this->assertArrayHasKey('kondisi', $storeRules);
        $this->assertArrayHasKey('status', $storeRules);
        $this->assertArrayHasKey('keterangan', $storeRules);
        $this->assertArrayNotHasKey('kode_inventaris', $storeRules);

        $aset = new Aset;
        $aset->id = 31;

        $updateRequest = UpdateAsetRequest::create('/admin/inventaris/aset/'.SqidCodec::encode(31), 'PUT', [
            'data_barang_id' => SqidCodec::encode(1),
            'ruangan_id' => SqidCodec::encode(2),
            'kode_inventaris' => ' brg-001.2026.0001 ',
            'kondisi' => Aset::KONDISI_RUSAK_BERAT,
            'status' => Aset::STATUS_AFKIR,
            'keterangan' => ' Rangka kaki patah ',
        ]);
        $updateRequest->setRouteResolver(static function () use ($aset): object {
            return new class($aset)
            {
                public function __construct(private Aset $aset) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'aset' ? $this->aset : $default;
                }
            };
        });

        $prepareUpdate = new \ReflectionMethod($updateRequest, 'prepareForValidation');
        $prepareUpdate->invoke($updateRequest);

        $this->assertSame(1, $updateRequest->input('data_barang_id'));
        $this->assertSame(2, $updateRequest->input('ruangan_id'));
        $this->assertSame('BRG-001.2026.0001', $updateRequest->input('kode_inventaris'));
        $this->assertSame('Rangka kaki patah', $updateRequest->input('keterangan'));

        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('kode_inventaris', $updateRules);
        $this->assertStringContainsString('"31"', (string) $updateRules['kode_inventaris'][4]);
    }

    public function test_aset_views_render_with_eager_loaded_relations_select2_and_sqids(): void
    {
        View::share('errors', new ViewErrorBag);

        $kategori = new Kategori([
            'kode' => 'KTG-MBL',
            'nama' => 'Mebelair',
            'jenis' => Kategori::JENIS_ASET_TETAP,
        ]);
        $kategori->id = 1;

        $barang = new DataBarang([
            'kategori_id' => 1,
            'kode_barang' => 'KRS-001',
            'nama_barang' => 'Kursi Siswa Kayu',
            'satuan' => 'Unit',
        ]);
        $barang->id = 5;
        $barang->setRelation('kategori', $kategori);

        $gedung = new Gedung([
            'kode_gedung' => 'GD-A',
            'nama_gedung' => 'Gedung Utama',
            'jumlah_lantai' => 3,
            'is_active' => true,
        ]);
        $gedung->id = 1;

        $ruangan = new Ruangan([
            'gedung_id' => 1,
            'kode_ruangan' => 'KLS-1A',
            'nama_ruangan' => 'Kelas 1A',
            'lantai' => 1,
            'is_active' => true,
        ]);
        $ruangan->id = 9;
        $ruangan->setRelation('gedung', $gedung);

        $asetItem = new Aset([
            'data_barang_id' => 5,
            'ruangan_id' => 9,
            'kode_inventaris' => 'KRS-001.2026.0001',
            'kondisi' => Aset::KONDISI_RUSAK_RINGAN,
            'status' => Aset::STATUS_AKTIF,
            'keterangan' => 'Sandaran agak longgar',
        ]);
        $asetItem->id = 55;
        $asetItem->setRelation('dataBarang', $barang);
        $asetItem->setRelation('ruangan', $ruangan);

        $asetCollection = new EloquentCollection([$asetItem]);

        $dataBarangOptions = new EloquentCollection([$barang]);
        $ruanganOptions = new EloquentCollection([$ruangan]);
        $kondisiOptions = Aset::kondisiOptions();
        $statusOptions = Aset::statusOptions();

        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $sqid = SqidCodec::encode(55);

        $barangStats = collect([
            [
                'data_barang_id' => 5,
                'kode_barang' => 'KRS-001',
                'nama_barang' => 'Kursi Siswa Kayu',
                'kategori_nama' => 'Mebelair',
                'satuan' => 'Unit',
                'total' => 50,
                Aset::KONDISI_BAIK => 48,
                Aset::KONDISI_RUSAK_RINGAN => 2,
                Aset::KONDISI_RUSAK_BERAT => 0,
                'rusak_total' => 2,
                Aset::KONDISI_HILANG => 0,
            ],
        ]);

        $emptyIndexHtml = view('admin.inventaris.aset.index', [
            'asets' => new EloquentCollection,
            'hasActiveFilter' => false,
            'activeTab' => 'unit',
            'summary' => [
                'total' => 50,
                Aset::KONDISI_BAIK => 48,
                Aset::KONDISI_RUSAK_RINGAN => 2,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ],
            'barangStats' => $barangStats,
            'ruanganOptions' => $ruanganOptions,
            'dataBarangOptions' => $dataBarangOptions,
            'kondisiOptions' => $kondisiOptions,
            'statusOptions' => $statusOptions,
            'filters' => [],
        ])->render();

        $this->assertStringContainsString('Filter Inventaris', $emptyIndexHtml);
        $this->assertStringContainsString('Tampilkan Data', $emptyIndexHtml);
        $this->assertStringContainsString('Data Belum Ditampilkan', $emptyIndexHtml);
        $this->assertStringContainsString('Statistik per Barang', $emptyIndexHtml);
        $this->assertStringContainsString('50 Unit', $emptyIndexHtml);
        $this->assertStringContainsString('Lihat Unit', $emptyIndexHtml);
        $this->assertStringNotContainsString('id="myTable2"', $emptyIndexHtml);

        $indexHtml = view('admin.inventaris.aset.index', [
            'asets' => $asetCollection,
            'hasActiveFilter' => true,
            'activeTab' => 'unit',
            'summary' => [
                'total' => 1,
                Aset::KONDISI_BAIK => 0,
                Aset::KONDISI_RUSAK_RINGAN => 1,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ],
            'barangStats' => $barangStats,
            'ruanganOptions' => $ruanganOptions,
            'dataBarangOptions' => $dataBarangOptions,
            'kondisiOptions' => $kondisiOptions,
            'statusOptions' => $statusOptions,
            'filters' => ['ruangan_id' => 9],
        ])->render();

        $this->assertStringContainsString('Inventaris Aset', $indexHtml);
        $this->assertStringContainsString('TAMBAH BARU', $indexHtml);
        $this->assertStringContainsString('1 Filter Aktif', $indexHtml);
        $this->assertStringContainsString('Ruangan: Kelas 1A', $indexHtml);
        $this->assertStringContainsString('Daftar Unit Aset', $indexHtml);
        $this->assertStringContainsString('Statistik per Barang', $indexHtml);
        $this->assertStringContainsString('KRS-001.2026.0001', $indexHtml);
        $this->assertStringContainsString('Kursi Siswa Kayu', $indexHtml);
        $this->assertStringContainsString('Kelas 1A', $indexHtml);
        $this->assertStringContainsString('Rusak Ringan', $indexHtml);
        $this->assertStringContainsString('Aktif', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.show', $asetItem), $indexHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.edit', $asetItem), $indexHtml);
        $this->assertStringContainsString('Cetak KIR', $indexHtml);
        $this->assertStringContainsString('Cetak Label QR', $indexHtml);
        $this->assertStringContainsString('Ubah / Pindah Massal', $indexHtml);
        $this->assertStringContainsString('Detail &amp; Riwayat', $indexHtml);
        $this->assertStringContainsString('aset-checkbox', $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('id="myTable2"', $indexHtml);
        $this->assertStringContainsString('value="'.SqidCodec::encode(55).'"', $indexHtml);
        $this->assertStringContainsString('value="'.SqidCodec::encode(9).'"', $indexHtml);
        $this->assertStringContainsString('value="'.SqidCodec::encode(5).'"', $indexHtml);
        $this->assertStringNotContainsString('value="55"', $indexHtml);
        $this->assertStringNotContainsString('value="9"', $indexHtml);
        $this->assertStringNotContainsString('value="5"', $indexHtml);
        $this->assertStringNotContainsString('Navigasi Halaman', $indexHtml);
        $this->assertStringNotContainsString('Showing', $indexHtml);
        $this->assertStringContainsString('action-dropdown-menu', $indexHtml);
        $this->assertStringContainsString('delete-button', $indexHtml);

        $createHtml = view('admin.inventaris.aset.create', compact(
            'dataBarangOptions',
            'ruanganOptions',
            'kondisiOptions',
            'statusOptions'
        ))->render();
        $this->assertStringContainsString('Create Inventaris Aset', $createHtml);
        $this->assertStringContainsString('select2', $createHtml);
        $this->assertStringContainsString('name="tahun"', $createHtml);
        $this->assertStringContainsString('name="jumlah_unit"', $createHtml);
        $this->assertStringContainsString('KRS-001 - Kursi Siswa Kayu (Mebelair)', $createHtml);
        $this->assertStringContainsString('KLS-1A - Kelas 1A (Gedung Utama)', $createHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.store'), $createHtml);

        $editHtml = view('admin.inventaris.aset.edit', [
            'aset' => $asetItem,
            'dataBarangOptions' => $dataBarangOptions,
            'ruanganOptions' => $ruanganOptions,
            'kondisiOptions' => $kondisiOptions,
            'statusOptions' => $statusOptions,
        ])->render();
        $this->assertStringContainsString('Perbarui Inventaris Aset', $editHtml);
        $this->assertStringContainsString('Update Data (KRS-001.2026.0001)', $editHtml);
        $this->assertStringContainsString('name="kode_inventaris"', $editHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.update', $asetItem), $editHtml);
        $this->assertStringContainsString($sqid, $editHtml);
    }

    public function test_unauthenticated_and_non_super_admin_requests_to_inventaris_aset_are_blocked(): void
    {
        $this->get(route('admin.inventaris.aset.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $nonAdminUser = $this->makeMockUser(isSuperAdmin: false);

        $this->actingAs($nonAdminUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.index'))
            ->assertForbidden();
    }

    public function test_super_admin_index_and_create_render_via_controller_and_invalid_sqid_returns_404(): void
    {
        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $kategori = new Kategori([
            'kode' => 'KTG-ELK',
            'nama' => 'Elektronik',
            'jenis' => Kategori::JENIS_ASET_TETAP,
        ]);
        $kategori->id = 1;

        $barang = new DataBarang([
            'kategori_id' => 1,
            'kode_barang' => 'PRJ-001',
            'nama_barang' => 'Proyektor LCD',
            'satuan' => 'Unit',
        ]);
        $barang->id = 4;
        $barang->setRelation('kategori', $kategori);

        $gedung = new Gedung([
            'kode_gedung' => 'GD-B',
            'nama_gedung' => 'Gedung Timur',
            'jumlah_lantai' => 2,
            'is_active' => true,
        ]);
        $gedung->id = 2;

        $ruangan = new Ruangan([
            'gedung_id' => 2,
            'kode_ruangan' => 'KLS-2B',
            'nama_ruangan' => 'Kelas 2B',
            'lantai' => 2,
            'is_active' => true,
        ]);
        $ruangan->id = 10;
        $ruangan->setRelation('gedung', $gedung);

        $aset = new Aset([
            'data_barang_id' => 4,
            'ruangan_id' => 10,
            'kode_inventaris' => 'PRJ-001.2026.0003',
            'kondisi' => Aset::KONDISI_BAIK,
            'status' => Aset::STATUS_AKTIF,
        ]);
        $aset->id = 61;
        $aset->setRelation('dataBarang', $barang);
        $aset->setRelation('ruangan', $ruangan);

        $ruanganSqid = SqidCodec::encode(10);
        $expectedUnfiltered = [
            'ruangan_id' => null,
            'data_barang_id' => null,
            'kondisi' => null,
            'status' => null,
        ];
        $expectedFiltered = [
            'ruangan_id' => 10,
            'data_barang_id' => null,
            'kondisi' => null,
            'status' => null,
        ];

        $this->assertSame($expectedFiltered, AsetService::decodeFilters(['ruangan_id' => $ruanganSqid]));
        $this->assertSame(['ruangan_id' => $ruanganSqid], AsetService::encodeFiltersForUrl($expectedFiltered));
        $this->assertSame($ruanganSqid, SqidCodec::encodeNullable(10));
        $this->assertNull(SqidCodec::encodeNullable(0));
        $this->assertSame([10, 4], SqidCodec::decodeArray([$ruanganSqid, SqidCodec::encode(4), 'invalid']));

        $mockService = Mockery::mock(AsetService::class);
        $mockService->shouldReceive('hasActiveFilter')
            ->once()
            ->with($expectedUnfiltered)
            ->andReturn(false);
        $mockService->shouldReceive('hasActiveFilter')
            ->once()
            ->with($expectedFiltered)
            ->andReturn(true);
        $mockService->shouldReceive('listAll')
            ->once()
            ->with($expectedFiltered)
            ->andReturn(new EloquentCollection([$aset]));
        $mockService->shouldReceive('getSummaryStats')
            ->twice()
            ->andReturn([
                'total' => 1,
                Aset::KONDISI_BAIK => 1,
                Aset::KONDISI_RUSAK_RINGAN => 0,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ]);
        $mockService->shouldReceive('getRekapPerBarang')
            ->twice()
            ->andReturn(collect([
                [
                    'data_barang_id' => 4,
                    'kode_barang' => 'PRJ-001',
                    'nama_barang' => 'Proyektor LCD',
                    'kategori_nama' => 'Elektronik',
                    'satuan' => 'Unit',
                    'total' => 1,
                    Aset::KONDISI_BAIK => 1,
                    Aset::KONDISI_RUSAK_RINGAN => 0,
                    Aset::KONDISI_RUSAK_BERAT => 0,
                    'rusak_total' => 0,
                    Aset::KONDISI_HILANG => 0,
                ],
            ]));
        $mockService->shouldReceive('getRuanganOptions')
            ->times(3)
            ->andReturn(new EloquentCollection([$ruangan]));
        $mockService->shouldReceive('getDataBarangOptions')
            ->times(3)
            ->andReturn(new EloquentCollection([$barang]));

        $this->app->instance(AsetService::class, $mockService);

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.index'))
            ->assertOk()
            ->assertSee('Inventaris Aset')
            ->assertSee('Data Belum Ditampilkan')
            ->assertSee('Statistik per Barang')
            ->assertSee('Proyektor LCD')
            ->assertDontSee('PRJ-001.2026.0003');

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.index', ['ruangan_id' => $ruanganSqid]))
            ->assertOk()
            ->assertSee('Inventaris Aset')
            ->assertSee('TAMBAH BARU')
            ->assertSee('PRJ-001.2026.0003')
            ->assertSee('Proyektor LCD')
            ->assertSee('Kelas 2B')
            ->assertSee('Total Unit')
            ->assertSee(SqidCodec::encode(61));

        $formattedStats = AsetService::formatRekapPerBarang([$barang], collect([
            4 => (object) [
                'data_barang_id' => 4,
                'total_unit' => 12,
                'total_baik' => 9,
                'total_rusak_ringan' => 2,
                'total_rusak_berat' => 1,
                'total_hilang' => 0,
            ],
        ]));
        $this->assertCount(1, $formattedStats);
        $this->assertSame(12, $formattedStats[0]['total']);
        $this->assertSame(9, $formattedStats[0][Aset::KONDISI_BAIK]);
        $this->assertSame(2, $formattedStats[0][Aset::KONDISI_RUSAK_RINGAN]);
        $this->assertSame(1, $formattedStats[0][Aset::KONDISI_RUSAK_BERAT]);
        $this->assertSame(3, $formattedStats[0]['rusak_total']);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.create'))
            ->assertOk()
            ->assertSee('Create Inventaris Aset')
            ->assertSee('PRJ-001 - Proyektor LCD (Elektronik)');

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get('/admin/inventaris/aset/invalid-sqid-xyz/edit')
            ->assertNotFound();
    }

    public function test_riwayat_aset_diff_builder_and_kir_summarizer_work_accurately(): void
    {
        $riwayat = new RiwayatAset([
            'jenis_aktivitas' => RiwayatAset::AKTIVITAS_MUTASI_RUANGAN,
        ]);
        $riwayat->id = 12;

        $this->assertSame(SqidCodec::encode(12), $riwayat->getRouteKey());
        $this->assertSame('Mutasi Ruangan', $riwayat->aktivitas_label);
        $this->assertInstanceOf(BelongsTo::class, $riwayat->aset());
        $this->assertInstanceOf(BelongsTo::class, $riwayat->user());
        $this->assertInstanceOf(BelongsTo::class, $riwayat->ruanganLama());
        $this->assertInstanceOf(BelongsTo::class, $riwayat->ruanganBaru());
        $this->assertInstanceOf(HasMany::class, (new Aset)->riwayats());

        $before = [
            'data_barang_id' => 1,
            'ruangan_id' => 10,
            'kode_inventaris' => 'KRS-SD.2026.0001',
            'kondisi' => Aset::KONDISI_BAIK,
            'status' => Aset::STATUS_AKTIF,
            'keterangan' => null,
        ];
        $after = [
            'data_barang_id' => 1,
            'ruangan_id' => 12,
            'kode_inventaris' => 'KRS-SD.2026.0001',
            'kondisi' => Aset::KONDISI_RUSAK_RINGAN,
            'status' => Aset::STATUS_PERBAIKAN,
            'keterangan' => null,
        ];

        $entries = AsetService::buildUpdateChangePayloads($before, $after, 5, 'Pindah dan diperbaiki');
        $this->assertCount(3, $entries);
        $this->assertSame(RiwayatAset::AKTIVITAS_MUTASI_RUANGAN, $entries[0]['jenis_aktivitas']);
        $this->assertSame(10, $entries[0]['ruangan_lama_id']);
        $this->assertSame(12, $entries[0]['ruangan_baru_id']);
        $this->assertSame(RiwayatAset::AKTIVITAS_PERUBAHAN_KONDISI, $entries[1]['jenis_aktivitas']);
        $this->assertSame(Aset::KONDISI_RUSAK_RINGAN, $entries[1]['kondisi_baru']);
        $this->assertSame(RiwayatAset::AKTIVITAS_PERUBAHAN_STATUS, $entries[2]['jenis_aktivitas']);
        $this->assertSame(Aset::STATUS_PERBAIKAN, $entries[2]['status_baru']);

        $unchanged = AsetService::buildUpdateChangePayloads($before, $before, 5);
        $this->assertCount(0, $unchanged);

        $kategori = new Kategori(['kode' => 'MBL', 'nama' => 'Mebelair', 'jenis' => Kategori::JENIS_ASET_TETAP]);
        $kategori->id = 1;
        $kursi = new DataBarang(['kategori_id' => 1, 'kode_barang' => 'KRS-SD', 'nama_barang' => 'Kursi Informa', 'satuan' => 'Unit']);
        $kursi->id = 1;
        $kursi->setRelation('kategori', $kategori);

        $unit1 = new Aset(['data_barang_id' => 1, 'kode_inventaris' => 'KRS-SD.2026.0001', 'kondisi' => Aset::KONDISI_BAIK]);
        $unit1->setRelation('dataBarang', $kursi);
        $unit2 = new Aset(['data_barang_id' => 1, 'kode_inventaris' => 'KRS-SD.2026.0002', 'kondisi' => Aset::KONDISI_RUSAK_RINGAN]);
        $unit2->setRelation('dataBarang', $kursi);

        $kirRows = AsetService::summarizeForKir([$unit1, $unit2]);
        $this->assertCount(1, $kirRows);
        $this->assertSame(2, $kirRows[0]['total']);
        $this->assertSame(1, $kirRows[0][Aset::KONDISI_BAIK]);
        $this->assertSame(1, $kirRows[0][Aset::KONDISI_RUSAK_RINGAN]);
        $this->assertSame(['KRS-SD.2026.0001', 'KRS-SD.2026.0002'], $kirRows[0]['kodes']);
    }

    public function test_bulk_request_detail_and_print_views_work_and_routes_enforce_permissions(): void
    {
        $bulkRequest = BulkActionAsetRequest::create('/admin/inventaris/aset/bulk-action', 'POST', [
            'aset_ids' => [SqidCodec::encode(1), SqidCodec::encode(2)],
            'ruangan_id' => SqidCodec::encode(5),
            'catatan' => '  Pindah semester baru  ',
        ]);
        $prepareMethod = new \ReflectionMethod($bulkRequest, 'prepareForValidation');
        $prepareMethod->invoke($bulkRequest);
        $this->assertSame([1, 2], $bulkRequest->input('aset_ids'));
        $this->assertSame(5, $bulkRequest->input('ruangan_id'));
        $this->assertSame('Pindah semester baru', $bulkRequest->input('catatan'));
        $rules = $bulkRequest->rules();
        $this->assertArrayHasKey('aset_ids', $rules);
        $this->assertArrayHasKey('ruangan_id', $rules);
        $this->assertArrayHasKey('kondisi', $rules);
        $this->assertArrayHasKey('status', $rules);

        View::share('errors', new ViewErrorBag);
        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $kategori = new Kategori(['kode' => 'KTG-MBL', 'nama' => 'Mebelair', 'jenis' => Kategori::JENIS_ASET_TETAP]);
        $kategori->id = 1;
        $barang = new DataBarang(['kategori_id' => 1, 'kode_barang' => 'KRS-SD', 'nama_barang' => 'Kursi Informa', 'satuan' => 'Unit']);
        $barang->id = 2;
        $barang->setRelation('kategori', $kategori);
        $gedung = new Gedung(['kode_gedung' => 'GD-SD', 'nama_gedung' => 'Gedung SD', 'jumlah_lantai' => 2, 'is_active' => true]);
        $gedung->id = 3;
        $ruanganLama = new Ruangan(['gedung_id' => 3, 'kode_ruangan' => 'SD-GUD', 'nama_ruangan' => 'Gudang SD', 'lantai' => 1, 'is_active' => true]);
        $ruanganLama->id = 8;
        $ruanganLama->setRelation('gedung', $gedung);
        $ruanganBaru = new Ruangan(['gedung_id' => 3, 'kode_ruangan' => 'SD.KLS.001', 'nama_ruangan' => 'Ibnu Sina', 'lantai' => 1, 'is_active' => true]);
        $ruanganBaru->id = 9;
        $ruanganBaru->setRelation('gedung', $gedung);

        $riwayat = new RiwayatAset([
            'aset_id' => 91,
            'user_id' => 1,
            'jenis_aktivitas' => RiwayatAset::AKTIVITAS_MUTASI_RUANGAN,
            'ruangan_lama_id' => 8,
            'ruangan_baru_id' => 9,
            'catatan' => 'Penempatan kelas baru',
        ]);
        $riwayat->id = 44;
        $riwayat->setRelation('user', $user);
        $riwayat->setRelation('ruanganLama', $ruanganLama);
        $riwayat->setRelation('ruanganBaru', $ruanganBaru);

        $aset = new Aset([
            'data_barang_id' => 2,
            'ruangan_id' => 9,
            'kode_inventaris' => 'KRS-SD.2026.0001',
            'kondisi' => Aset::KONDISI_BAIK,
            'status' => Aset::STATUS_AKTIF,
        ]);
        $aset->id = 91;
        $aset->setRelation('dataBarang', $barang);
        $aset->setRelation('ruangan', $ruanganBaru);
        $aset->setRelation('riwayats', new EloquentCollection([$riwayat]));

        $showHtml = view('admin.inventaris.aset.show', ['aset' => $aset])->render();
        $this->assertStringContainsString('Detail Unit KRS-SD.2026.0001', $showHtml);
        $this->assertStringContainsString('Riwayat Mutasi & Kondisi Unit', $showHtml);
        $this->assertStringContainsString('Gudang SD', $showHtml);
        $this->assertStringContainsString('Ibnu Sina', $showHtml);
        $this->assertStringContainsString('Penempatan kelas baru', $showHtml);

        $kirHtml = view('admin.inventaris.aset.print-kir', [
            'asets' => new EloquentCollection([$aset]),
            'kirRows' => AsetService::summarizeForKir([$aset]),
            'summary' => [
                'total' => 1,
                Aset::KONDISI_BAIK => 1,
                Aset::KONDISI_RUSAK_RINGAN => 0,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ],
            'selectedRuangan' => $ruanganBaru,
            'filters' => ['ruangan_id' => 9],
        ])->render();
        $this->assertStringContainsString('Kartu Inventaris Ruangan (KIR)', $kirHtml);
        $this->assertStringContainsString('Kursi Informa', $kirHtml);
        $this->assertStringContainsString('KRS-SD.2026.0001', $kirHtml);

        $labelsHtml = view('admin.inventaris.aset.print-labels', [
            'asets' => new EloquentCollection([$aset]),
            'filters' => ['ruangan_id' => 9],
        ])->render();
        $this->assertStringContainsString('KRS-SD.2026.0001', $labelsHtml);
        $this->assertStringContainsString('SARPRAS PRIMA INSANI', $labelsHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.show', $aset), $labelsHtml);

        $mockService = Mockery::mock(AsetService::class);
        $mockService->shouldReceive('listAll')
            ->once()
            ->andReturn(new EloquentCollection([$aset]));
        $mockService->shouldReceive('getSummaryStats')
            ->once()
            ->andReturn([
                'total' => 1,
                Aset::KONDISI_BAIK => 1,
                Aset::KONDISI_RUSAK_RINGAN => 0,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ]);
        $mockService->shouldReceive('getRuanganOptions')
            ->once()
            ->andReturn(new EloquentCollection([$ruanganBaru]));
        $mockService->shouldReceive('getForLabels')
            ->once()
            ->andReturn(new EloquentCollection([$aset]));
        $this->app->instance(AsetService::class, $mockService);

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $ruangan9Sqid = SqidCodec::encode(9);

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.print-kir', ['ruangan_id' => $ruangan9Sqid]))
            ->assertOk()
            ->assertSee('Kartu Inventaris Ruangan (KIR)')
            ->assertSee('KRS-SD.2026.0001');

        $this->actingAs($user)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.print-labels', ['ruangan_id' => $ruangan9Sqid]))
            ->assertOk()
            ->assertSee('KRS-SD.2026.0001');

        $regularUser = $this->makeMockUser(isSuperAdmin: false);
        $this->actingAs($regularUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.print-kir'))
            ->assertForbidden();
    }

    private function makeMockUser(bool $isSuperAdmin): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isSuperAdmin ? 1 : 2;
        $user->name = $isSuperAdmin ? 'Super Admin' : 'Pengguna Biasa';
        $user->email = $isSuperAdmin ? 'superadmin@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(AsetPolicy::ROLE_SUPER_ADMIN)
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('hasAnyRole')
            ->with([AsetPolicy::ROLE_SUPER_ADMIN])
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
