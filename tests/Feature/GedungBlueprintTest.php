<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Master\StoreGedungRequest;
use App\Http\Requests\Admin\Master\UpdateGedungRequest;
use App\Models\Admin\Master\Gedung;
use App\Models\User;
use App\Policies\Admin\Master\GedungPolicy;
use App\Services\Admin\Master\GedungService;
use App\Support\SqidCodec;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Mockery;
use Tests\TestCase;

class GedungBlueprintTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_gedung_policy_is_registered_and_enforces_super_admin_role(): void
    {
        $this->assertInstanceOf(GedungPolicy::class, Gate::getPolicyFor(Gedung::class));

        $gedung = new Gedung;
        $gedung->id = 1;

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Gedung::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Gedung::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $gedung));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $gedung));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', Gedung::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', Gedung::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $gedung));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $gedung));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreGedungRequest::create('/admin/master/gedung', 'POST', [
            'kode_gedung' => ' gd-utama ',
            'nama_gedung' => ' Gedung Utama ',
            'lokasi' => '   ',
            'jumlah_lantai' => '3',
            'keterangan' => '  Gedung induk sekolah  ',
            'is_active' => '1',
        ]);

        $prepareMethod = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareMethod->invoke($storeRequest);

        $this->assertSame('GD-UTAMA', $storeRequest->input('kode_gedung'));
        $this->assertSame('Gedung Utama', $storeRequest->input('nama_gedung'));
        $this->assertNull($storeRequest->input('lokasi'));
        $this->assertSame('Gedung induk sekolah', $storeRequest->input('keterangan'));
        $this->assertTrue($storeRequest->input('is_active'));

        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('kode_gedung', $storeRules);
        $this->assertArrayHasKey('nama_gedung', $storeRules);
        $this->assertArrayHasKey('lokasi', $storeRules);
        $this->assertArrayHasKey('jumlah_lantai', $storeRules);
        $this->assertArrayHasKey('keterangan', $storeRules);
        $this->assertArrayHasKey('is_active', $storeRules);

        $gedung = new Gedung;
        $gedung->id = 7;

        $updateRequest = UpdateGedungRequest::create('/admin/master/gedung/'.SqidCodec::encode(7), 'PUT', [
            'kode_gedung' => 'GD-07',
            'nama_gedung' => 'Gedung Tujuh',
            'jumlah_lantai' => '2',
            'is_active' => '0',
        ]);
        $updateRequest->setRouteResolver(static function () use ($gedung): object {
            return new class($gedung)
            {
                public function __construct(private Gedung $gedung) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'gedung' ? $this->gedung : $default;
                }
            };
        });

        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('kode_gedung', $updateRules);
        $this->assertStringContainsString('"7"', (string) $updateRules['kode_gedung'][4]);
    }

    public function test_gedung_service_blocks_delete_when_related_count_exists(): void
    {
        $gedung = new class extends Gedung
        {
            public function ruangans(): void
            {
                // Placeholder relasi untuk verifikasi proteksi delete di GedungService.
            }
        };
        $gedung->id = 9;
        $gedung->nama_gedung = 'Gedung Sains';
        $gedung->setRawAttributes([
            'id' => 9,
            'nama_gedung' => 'Gedung Sains',
            'ruangans_count' => 3,
        ], true);

        $service = new GedungService;

        $this->assertFalse($service->delete($gedung));
    }

    public function test_gedung_views_and_reusable_components_render_with_sqids(): void
    {
        View::share('errors', new ViewErrorBag);

        $gedungItem = new Gedung([
            'kode_gedung' => 'GD-A',
            'nama_gedung' => 'Gedung Utama',
            'lokasi' => 'Kampus Barat',
            'jumlah_lantai' => 3,
            'keterangan' => 'Gedung operasional utama',
            'is_active' => true,
        ]);
        $gedungItem->id = 12;

        $paginator = new LengthAwarePaginator(
            items: collect([$gedungItem]),
            total: 1,
            perPage: 10,
            currentPage: 1,
            options: ['path' => route('admin.master.gedung.index')]
        );

        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $sqid = SqidCodec::encode(12);

        $indexHtml = view('admin.master.gedung.index', [
            'gedung' => $paginator,
        ])->render();

        $this->assertStringContainsString('Gedung', $indexHtml);
        $this->assertStringContainsString('TAMBAH BARU', $indexHtml);
        $this->assertStringContainsString('GD-A', $indexHtml);
        $this->assertStringContainsString('Gedung Utama', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.master.gedung.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.master.gedung.edit', $gedungItem), $indexHtml);
        $this->assertStringContainsString(route('admin.master.gedung.toggle-active', $gedungItem), $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('action-dropdown-menu', $indexHtml);
        $this->assertStringContainsString('delete-button', $indexHtml);

        $createHtml = view('admin.master.gedung.create')->render();
        $this->assertStringContainsString('Create Gedung', $createHtml);
        $this->assertStringContainsString(route('admin.master.gedung.store'), $createHtml);

        $editHtml = view('admin.master.gedung.edit', ['gedung' => $gedungItem])->render();
        $this->assertStringContainsString('Perbarui Gedung', $editHtml);
        $this->assertStringContainsString('Update Data', $editHtml);
        $this->assertStringContainsString(route('admin.master.gedung.update', $gedungItem), $editHtml);
        $this->assertStringContainsString($sqid, $editHtml);
    }

    public function test_unauthenticated_and_non_super_admin_requests_to_master_gedung_are_blocked(): void
    {
        $this->get(route('admin.master.gedung.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $nonAdminUser = $this->makeMockUser(isSuperAdmin: false);

        $this->actingAs($nonAdminUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.gedung.index'))
            ->assertForbidden();
    }

    public function test_super_admin_index_renders_via_controller_and_invalid_sqid_returns_404(): void
    {
        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $gedung = new Gedung([
            'kode_gedung' => 'GD-01',
            'nama_gedung' => 'Gedung Satu',
            'lokasi' => 'Kampus Utama',
            'jumlah_lantai' => 2,
            'is_active' => true,
        ]);
        $gedung->id = 5;

        $mockService = Mockery::mock(GedungService::class);
        $mockService->shouldReceive('paginate')
            ->once()
            ->andReturn(new LengthAwarePaginator(
                items: collect([$gedung]),
                total: 1,
                perPage: 10,
                currentPage: 1,
                options: ['path' => route('admin.master.gedung.index')]
            ));
        $this->app->instance(GedungService::class, $mockService);

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.gedung.index'))
            ->assertOk()
            ->assertSee('Master Data Gedung')
            ->assertSee('TAMBAH BARU')
            ->assertSee('GD-01')
            ->assertSee(SqidCodec::encode(5));

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get('/admin/master/gedung/invalid-sqid-xyz/edit')
            ->assertNotFound();
    }

    private function makeMockUser(bool $isSuperAdmin): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isSuperAdmin ? 1 : 2;
        $user->name = $isSuperAdmin ? 'Super Admin' : 'Pengguna Biasa';
        $user->email = $isSuperAdmin ? 'superadmin@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(GedungPolicy::ROLE_SUPER_ADMIN)
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('hasAnyRole')
            ->with([GedungPolicy::ROLE_SUPER_ADMIN])
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
