<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Inventaris\StoreAsetRequest;
use App\Http\Requests\Admin\Inventaris\UpdateAsetRequest;
use App\Models\Admin\Inventaris\Aset;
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
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Aset::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $aset));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $aset));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', Aset::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', Aset::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $aset));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $aset));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreAsetRequest::create('/admin/inventaris/aset', 'POST', [
            'data_barang_id' => '1',
            'ruangan_id' => '2',
            'kondisi' => Aset::KONDISI_BAIK,
            'status' => Aset::STATUS_AKTIF,
            'keterangan' => '   ',
        ]);

        $prepareStore = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareStore->invoke($storeRequest);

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
            'data_barang_id' => '1',
            'ruangan_id' => '2',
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

        $emptyIndexHtml = view('admin.inventaris.aset.index', [
            'asets' => new EloquentCollection,
            'hasActiveFilter' => false,
            'summary' => [
                'total' => 50,
                Aset::KONDISI_BAIK => 48,
                Aset::KONDISI_RUSAK_RINGAN => 2,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ],
            'ruanganOptions' => $ruanganOptions,
            'dataBarangOptions' => $dataBarangOptions,
            'kondisiOptions' => $kondisiOptions,
            'statusOptions' => $statusOptions,
            'filters' => [],
        ])->render();

        $this->assertStringContainsString('Filter Inventaris', $emptyIndexHtml);
        $this->assertStringContainsString('Tampilkan Data', $emptyIndexHtml);
        $this->assertStringContainsString('Data Belum Ditampilkan', $emptyIndexHtml);
        $this->assertStringNotContainsString('id="myTable2"', $emptyIndexHtml);

        $indexHtml = view('admin.inventaris.aset.index', [
            'asets' => $asetCollection,
            'hasActiveFilter' => true,
            'summary' => [
                'total' => 1,
                Aset::KONDISI_BAIK => 0,
                Aset::KONDISI_RUSAK_RINGAN => 1,
                Aset::KONDISI_RUSAK_BERAT => 0,
                Aset::KONDISI_HILANG => 0,
            ],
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
        $this->assertStringContainsString('1 unit ditemukan', $indexHtml);
        $this->assertStringContainsString('KRS-001.2026.0001', $indexHtml);
        $this->assertStringContainsString('Kursi Siswa Kayu', $indexHtml);
        $this->assertStringContainsString('Kelas 1A', $indexHtml);
        $this->assertStringContainsString('Rusak Ringan', $indexHtml);
        $this->assertStringContainsString('Aktif', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.inventaris.aset.edit', $asetItem), $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('id="myTable2"', $indexHtml);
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

        $mockService = Mockery::mock(AsetService::class);
        $mockService->shouldReceive('hasActiveFilter')
            ->once()
            ->with([])
            ->andReturn(false);
        $mockService->shouldReceive('hasActiveFilter')
            ->once()
            ->with(['ruangan_id' => '10'])
            ->andReturn(true);
        $mockService->shouldReceive('listAll')
            ->once()
            ->with(['ruangan_id' => '10'])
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
            ->assertDontSee('PRJ-001.2026.0003');

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.inventaris.aset.index', ['ruangan_id' => 10]))
            ->assertOk()
            ->assertSee('Inventaris Aset')
            ->assertSee('TAMBAH BARU')
            ->assertSee('PRJ-001.2026.0003')
            ->assertSee('Proyektor LCD')
            ->assertSee('Kelas 2B')
            ->assertSee('Total Unit')
            ->assertSee(SqidCodec::encode(61));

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
