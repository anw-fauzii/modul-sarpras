<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Master\StoreKategoriRequest;
use App\Http\Requests\Admin\Master\UpdateKategoriRequest;
use App\Models\Admin\Master\Kategori;
use App\Models\User;
use App\Policies\Admin\Master\KategoriPolicy;
use App\Services\Admin\Master\KategoriService;
use App\Support\SqidCodec;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class KategoriBlueprintTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_kategori_model_uses_sqid_and_resolves_jenis_labels(): void
    {
        $kategori = new Kategori([
            'kode' => 'KTG-01',
            'nama' => 'Elektronik',
            'jenis' => Kategori::JENIS_ASET_TETAP,
        ]);
        $kategori->id = 31;

        $expectedSqid = SqidCodec::encode(31);

        $this->assertSame($expectedSqid, $kategori->getRouteKey());
        $this->assertSame($expectedSqid, $kategori->sqid);
        $this->assertSame('Aset Tetap', $kategori->jenis_label);
        $this->assertStringContainsString($expectedSqid, route('admin.master.kategori.edit', $kategori));

        $habisPakai = new Kategori([
            'kode' => 'KTG-02',
            'nama' => 'Alat Tulis Kantor',
            'jenis' => Kategori::JENIS_HABIS_PAKAI,
        ]);
        $this->assertSame('Habis Pakai', $habisPakai->jenis_label);

        $this->expectException(HttpException::class);

        try {
            $kategori->resolveRouteBinding('invalid-kategori-sqid!');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_kategori_policy_is_registered_and_enforces_super_admin_role(): void
    {
        $this->assertInstanceOf(KategoriPolicy::class, Gate::getPolicyFor(Kategori::class));

        $kategori = new Kategori;
        $kategori->id = 1;

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Kategori::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Kategori::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $kategori));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $kategori));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', Kategori::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', Kategori::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $kategori));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $kategori));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreKategoriRequest::create('/admin/master/kategori', 'POST', [
            'kode' => ' ktg-elk ',
            'nama' => ' Peralatan Elektronik ',
            'jenis' => ' aset_tetap ',
        ]);

        $prepareMethod = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareMethod->invoke($storeRequest);

        $this->assertSame('KTG-ELK', $storeRequest->input('kode'));
        $this->assertSame('Peralatan Elektronik', $storeRequest->input('nama'));
        $this->assertSame('aset_tetap', $storeRequest->input('jenis'));

        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('kode', $storeRules);
        $this->assertArrayHasKey('nama', $storeRules);
        $this->assertArrayHasKey('jenis', $storeRules);

        $kategori = new Kategori;
        $kategori->id = 10;

        $updateRequest = UpdateKategoriRequest::create('/admin/master/kategori/'.SqidCodec::encode(10), 'PUT', [
            'kode' => 'KTG-ATK',
            'nama' => 'Alat Tulis',
            'jenis' => 'habis_pakai',
        ]);
        $updateRequest->setRouteResolver(static function () use ($kategori): object {
            return new class($kategori)
            {
                public function __construct(private Kategori $kategori) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'kategori' ? $this->kategori : $default;
                }
            };
        });

        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('kode', $updateRules);
        $this->assertStringContainsString('"10"', (string) $updateRules['kode'][4]);
    }

    public function test_kategori_service_blocks_delete_when_related_count_exists(): void
    {
        $kategori = new class extends Kategori
        {
            public function asets(): void
            {
                // Placeholder relasi untuk verifikasi proteksi delete di KategoriService.
            }
        };
        $kategori->id = 15;
        $kategori->nama = 'Elektronik';
        $kategori->setRawAttributes([
            'id' => 15,
            'nama' => 'Elektronik',
            'asets_count' => 2,
        ], true);

        $service = new KategoriService;

        $this->assertFalse($service->delete($kategori));
    }

    public function test_kategori_views_render_with_select2_sqids_and_3dot_actions(): void
    {
        View::share('errors', new ViewErrorBag);

        $kategoriItem = new Kategori([
            'kode' => 'KTG-ELK',
            'nama' => 'Elektronik',
            'jenis' => Kategori::JENIS_ASET_TETAP,
        ]);
        $kategoriItem->id = 18;

        $paginator = new LengthAwarePaginator(
            items: collect([$kategoriItem]),
            total: 1,
            perPage: 10,
            currentPage: 1,
            options: ['path' => route('admin.master.kategori.index')]
        );

        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $sqid = SqidCodec::encode(18);

        $indexHtml = view('admin.master.kategori.index', [
            'kategori' => $paginator,
        ])->render();

        $this->assertStringContainsString('Kategori', $indexHtml);
        $this->assertStringContainsString('TAMBAH BARU', $indexHtml);
        $this->assertStringContainsString('KTG-ELK', $indexHtml);
        $this->assertStringContainsString('Elektronik', $indexHtml);
        $this->assertStringContainsString('Aset Tetap', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.master.kategori.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.master.kategori.edit', $kategoriItem), $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('action-dropdown-menu', $indexHtml);
        $this->assertStringContainsString('delete-button', $indexHtml);

        $createHtml = view('admin.master.kategori.create')->render();
        $this->assertStringContainsString('Create Kategori', $createHtml);
        $this->assertStringContainsString('select2', $createHtml);
        $this->assertStringContainsString('Aset Tetap', $createHtml);
        $this->assertStringContainsString('Habis Pakai', $createHtml);
        $this->assertStringContainsString(route('admin.master.kategori.store'), $createHtml);

        $editHtml = view('admin.master.kategori.edit', ['kategori' => $kategoriItem])->render();
        $this->assertStringContainsString('Perbarui Kategori', $editHtml);
        $this->assertStringContainsString('Update Data', $editHtml);
        $this->assertStringContainsString(route('admin.master.kategori.update', $kategoriItem), $editHtml);
        $this->assertStringContainsString($sqid, $editHtml);
    }

    public function test_unauthenticated_and_non_super_admin_requests_to_master_kategori_are_blocked(): void
    {
        $this->get(route('admin.master.kategori.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $nonAdminUser = $this->makeMockUser(isSuperAdmin: false);

        $this->actingAs($nonAdminUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.kategori.index'))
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
        $kategori->id = 23;

        $mockService = Mockery::mock(KategoriService::class);
        $mockService->shouldReceive('paginate')
            ->once()
            ->andReturn(new LengthAwarePaginator(
                items: collect([$kategori]),
                total: 1,
                perPage: 10,
                currentPage: 1,
                options: ['path' => route('admin.master.kategori.index')]
            ));
        $this->app->instance(KategoriService::class, $mockService);

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.kategori.index'))
            ->assertOk()
            ->assertSee('Master Data Kategori')
            ->assertSee('TAMBAH BARU')
            ->assertSee('KTG-ATK')
            ->assertSee('Habis Pakai')
            ->assertSee('submenu-master-sarpras')
            ->assertSee(SqidCodec::encode(23));

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get('/admin/master/kategori/invalid-sqid-xyz/edit')
            ->assertNotFound();
    }

    private function makeMockUser(bool $isSuperAdmin): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isSuperAdmin ? 1 : 2;
        $user->name = $isSuperAdmin ? 'Super Admin' : 'Pengguna Biasa';
        $user->email = $isSuperAdmin ? 'superadmin@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(KategoriPolicy::ROLE_SUPER_ADMIN)
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('hasAnyRole')
            ->with([KategoriPolicy::ROLE_SUPER_ADMIN])
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
