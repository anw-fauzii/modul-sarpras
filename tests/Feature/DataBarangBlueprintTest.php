<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Master\StoreDataBarangRequest;
use App\Http\Requests\Admin\Master\UpdateDataBarangRequest;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Kategori;
use App\Models\User;
use App\Policies\Admin\Master\DataBarangPolicy;
use App\Services\Admin\Master\DataBarangService;
use App\Support\SqidCodec;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DataBarangBlueprintTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_data_barang_model_uses_sqid_and_defines_kategori_relation(): void
    {
        $dataBarang = new DataBarang;
        $dataBarang->id = 41;

        $expectedSqid = SqidCodec::encode(41);

        $this->assertSame($expectedSqid, $dataBarang->getRouteKey());
        $this->assertSame($expectedSqid, $dataBarang->sqid);
        $this->assertStringContainsString($expectedSqid, route('admin.master.data-barang.edit', $dataBarang));
        $this->assertInstanceOf(BelongsTo::class, $dataBarang->kategori());
        $this->assertInstanceOf(HasMany::class, (new Kategori)->dataBarangs());

        $this->expectException(HttpException::class);

        try {
            $dataBarang->resolveRouteBinding('invalid-barang-sqid!');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_data_barang_policy_is_registered_and_enforces_super_admin_role(): void
    {
        $this->assertInstanceOf(DataBarangPolicy::class, Gate::getPolicyFor(DataBarang::class));

        $dataBarang = new DataBarang;
        $dataBarang->id = 1;

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', DataBarang::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', DataBarang::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $dataBarang));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $dataBarang));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', DataBarang::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', DataBarang::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $dataBarang));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $dataBarang));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreDataBarangRequest::create('/admin/master/data-barang', 'POST', [
            'kategori_id' => '1',
            'kode_barang' => ' brg-001 ',
            'nama_barang' => ' Proyektor Epson ',
            'satuan' => ' Unit ',
            'spesifikasi_umum' => '   ',
        ]);

        $prepareMethod = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareMethod->invoke($storeRequest);

        $this->assertSame('BRG-001', $storeRequest->input('kode_barang'));
        $this->assertSame('Proyektor Epson', $storeRequest->input('nama_barang'));
        $this->assertSame('Unit', $storeRequest->input('satuan'));
        $this->assertNull($storeRequest->input('spesifikasi_umum'));

        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('kategori_id', $storeRules);
        $this->assertArrayHasKey('kode_barang', $storeRules);
        $this->assertArrayHasKey('nama_barang', $storeRules);
        $this->assertArrayHasKey('satuan', $storeRules);
        $this->assertArrayHasKey('spesifikasi_umum', $storeRules);

        $dataBarang = new DataBarang;
        $dataBarang->id = 13;

        $updateRequest = UpdateDataBarangRequest::create('/admin/master/data-barang/'.SqidCodec::encode(13), 'PUT', [
            'kategori_id' => '1',
            'kode_barang' => 'BRG-013',
            'nama_barang' => 'Laptop',
            'satuan' => 'Unit',
        ]);
        $updateRequest->setRouteResolver(static function () use ($dataBarang): object {
            return new class($dataBarang)
            {
                public function __construct(private DataBarang $dataBarang) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'data_barang' ? $this->dataBarang : $default;
                }
            };
        });

        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('kode_barang', $updateRules);
        $this->assertStringContainsString('"13"', (string) $updateRules['kode_barang'][4]);
    }

    public function test_data_barang_service_blocks_delete_when_related_count_exists(): void
    {
        $dataBarang = new class extends DataBarang
        {
            public function inventaris(): void
            {
                // Placeholder relasi untuk verifikasi proteksi delete di DataBarangService.
            }
        };
        $dataBarang->id = 16;
        $dataBarang->nama_barang = 'Printer Laser';
        $dataBarang->setRawAttributes([
            'id' => 16,
            'nama_barang' => 'Printer Laser',
            'inventaris_count' => 3,
        ], true);

        $service = new DataBarangService;

        $this->assertFalse($service->delete($dataBarang));
    }

    public function test_data_barang_views_render_with_eager_loaded_kategori_select2_and_sqids(): void
    {
        View::share('errors', new ViewErrorBag);

        $kategoriOption = new Kategori([
            'kode' => 'KTG-ELK',
            'nama' => 'Elektronik',
            'jenis' => Kategori::JENIS_ASET_TETAP,
        ]);
        $kategoriOption->id = 1;

        $barangItem = new DataBarang([
            'kategori_id' => 1,
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Proyektor LCD',
            'satuan' => 'Unit',
            'spesifikasi_umum' => '3600 Lumens HDMI',
        ]);
        $barangItem->id = 25;
        $barangItem->setRelation('kategori', $kategoriOption);

        $paginator = new LengthAwarePaginator(
            items: collect([$barangItem]),
            total: 1,
            perPage: 10,
            currentPage: 1,
            options: ['path' => route('admin.master.data-barang.index')]
        );

        $kategoriOptions = new EloquentCollection([$kategoriOption]);

        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $sqid = SqidCodec::encode(25);

        $indexHtml = view('admin.master.dataBarang.index', [
            'dataBarang' => $paginator,
        ])->render();

        $this->assertStringContainsString('Data Barang', $indexHtml);
        $this->assertStringContainsString('TAMBAH BARU', $indexHtml);
        $this->assertStringContainsString('BRG-001', $indexHtml);
        $this->assertStringContainsString('Proyektor LCD', $indexHtml);
        $this->assertStringContainsString('Elektronik', $indexHtml);
        $this->assertStringContainsString('Unit', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.master.data-barang.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.master.data-barang.edit', $barangItem), $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('action-dropdown-menu', $indexHtml);
        $this->assertStringContainsString('delete-button', $indexHtml);

        $createHtml = view('admin.master.dataBarang.create', compact('kategoriOptions'))->render();
        $this->assertStringContainsString('Create Data Barang', $createHtml);
        $this->assertStringContainsString('select2', $createHtml);
        $this->assertStringContainsString('KTG-ELK - Elektronik (Aset Tetap)', $createHtml);
        $this->assertStringContainsString(route('admin.master.data-barang.store'), $createHtml);

        $editHtml = view('admin.master.dataBarang.edit', [
            'dataBarang' => $barangItem,
            'kategoriOptions' => $kategoriOptions,
        ])->render();
        $this->assertStringContainsString('Perbarui Data Barang', $editHtml);
        $this->assertStringContainsString('Update Data', $editHtml);
        $this->assertStringContainsString(route('admin.master.data-barang.update', $barangItem), $editHtml);
        $this->assertStringContainsString($sqid, $editHtml);
    }

    public function test_unauthenticated_and_non_super_admin_requests_to_master_data_barang_are_blocked(): void
    {
        $this->get(route('admin.master.data-barang.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $nonAdminUser = $this->makeMockUser(isSuperAdmin: false);

        $this->actingAs($nonAdminUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.data-barang.index'))
            ->assertForbidden();
    }

    public function test_super_admin_index_renders_via_controller_and_invalid_sqid_returns_404(): void
    {
        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $kategori = new Kategori([
            'kode' => 'KTG-ATK',
            'nama' => 'Alat Tulis Kantor',
            'jenis' => Kategori::JENIS_HABIS_PAKAI,
        ]);
        $kategori->id = 2;

        $barang = new DataBarang([
            'kategori_id' => 2,
            'kode_barang' => 'BRG-102',
            'nama_barang' => 'Kertas A4 80gr',
            'satuan' => 'Rim',
            'spesifikasi_umum' => 'Kertas HVS putih',
        ]);
        $barang->id = 29;
        $barang->setRelation('kategori', $kategori);

        $mockService = Mockery::mock(DataBarangService::class);
        $mockService->shouldReceive('paginate')
            ->once()
            ->andReturn(new LengthAwarePaginator(
                items: collect([$barang]),
                total: 1,
                perPage: 10,
                currentPage: 1,
                options: ['path' => route('admin.master.data-barang.index')]
            ));
        $this->app->instance(DataBarangService::class, $mockService);

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.data-barang.index'))
            ->assertOk()
            ->assertSee('Master Data Barang')
            ->assertSee('TAMBAH BARU')
            ->assertSee('BRG-102')
            ->assertSee('Kertas A4 80gr')
            ->assertSee('Alat Tulis Kantor')
            ->assertSee('Rim')
            ->assertSee('submenu-master-sarpras')
            ->assertSee(SqidCodec::encode(29));

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get('/admin/master/data-barang/invalid-sqid-xyz/edit')
            ->assertNotFound();
    }

    private function makeMockUser(bool $isSuperAdmin): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isSuperAdmin ? 1 : 2;
        $user->name = $isSuperAdmin ? 'Super Admin' : 'Pengguna Biasa';
        $user->email = $isSuperAdmin ? 'superadmin@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(DataBarangPolicy::ROLE_SUPER_ADMIN)
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('hasAnyRole')
            ->with([DataBarangPolicy::ROLE_SUPER_ADMIN])
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
