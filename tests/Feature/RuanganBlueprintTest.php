<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\Master\StoreRuanganRequest;
use App\Http\Requests\Admin\Master\UpdateRuanganRequest;
use App\Models\Admin\Master\Gedung;
use App\Models\Admin\Master\Ruangan;
use App\Models\User;
use App\Policies\Admin\Master\RuanganPolicy;
use App\Services\Admin\Master\RuanganService;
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

class RuanganBlueprintTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_ruangan_model_uses_sqid_and_defines_gedung_relation(): void
    {
        $ruangan = new Ruangan;
        $ruangan->id = 21;

        $expectedSqid = SqidCodec::encode(21);

        $this->assertSame($expectedSqid, $ruangan->getRouteKey());
        $this->assertSame($expectedSqid, $ruangan->sqid);
        $this->assertStringContainsString($expectedSqid, route('admin.master.ruangan.edit', $ruangan));
        $this->assertInstanceOf(BelongsTo::class, $ruangan->gedung());
        $this->assertInstanceOf(HasMany::class, (new Gedung)->ruangans());

        $this->expectException(HttpException::class);

        try {
            $ruangan->resolveRouteBinding('invalid-ruangan-sqid!');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            throw $exception;
        }
    }

    public function test_ruangan_policy_is_registered_and_enforces_super_admin_role(): void
    {
        $this->assertInstanceOf(RuanganPolicy::class, Gate::getPolicyFor(Ruangan::class));

        $ruangan = new Ruangan;
        $ruangan->id = 1;

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Ruangan::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Ruangan::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $ruangan));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $ruangan));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);

        $this->assertFalse(Gate::forUser($regularUser)->allows('viewAny', Ruangan::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('create', Ruangan::class));
        $this->assertFalse(Gate::forUser($regularUser)->allows('update', $ruangan));
        $this->assertFalse(Gate::forUser($regularUser)->allows('delete', $ruangan));
    }

    public function test_form_requests_normalize_input_and_define_required_validation_rules(): void
    {
        $storeRequest = StoreRuanganRequest::create('/admin/master/ruangan', 'POST', [
            'gedung_id' => '1',
            'kode_ruangan' => ' rg-101 ',
            'nama_ruangan' => ' Ruang Kelas 1A ',
            'lantai' => '1',
            'kapasitas' => '',
            'keterangan' => '   ',
            'is_active' => '1',
        ]);

        $prepareMethod = new \ReflectionMethod($storeRequest, 'prepareForValidation');
        $prepareMethod->invoke($storeRequest);

        $this->assertSame('RG-101', $storeRequest->input('kode_ruangan'));
        $this->assertSame('Ruang Kelas 1A', $storeRequest->input('nama_ruangan'));
        $this->assertNull($storeRequest->input('kapasitas'));
        $this->assertNull($storeRequest->input('keterangan'));
        $this->assertTrue($storeRequest->input('is_active'));

        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('gedung_id', $storeRules);
        $this->assertArrayHasKey('kode_ruangan', $storeRules);
        $this->assertArrayHasKey('nama_ruangan', $storeRules);
        $this->assertArrayHasKey('lantai', $storeRules);
        $this->assertArrayHasKey('kapasitas', $storeRules);
        $this->assertArrayHasKey('keterangan', $storeRules);
        $this->assertArrayHasKey('is_active', $storeRules);

        $ruangan = new Ruangan;
        $ruangan->id = 8;

        $updateRequest = UpdateRuanganRequest::create('/admin/master/ruangan/'.SqidCodec::encode(8), 'PUT', [
            'gedung_id' => '1',
            'kode_ruangan' => 'RG-108',
            'nama_ruangan' => 'Lab Komputer',
            'lantai' => '2',
            'is_active' => '0',
        ]);
        $updateRequest->setRouteResolver(static function () use ($ruangan): object {
            return new class($ruangan)
            {
                public function __construct(private Ruangan $ruangan) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'ruangan' ? $this->ruangan : $default;
                }
            };
        });

        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('kode_ruangan', $updateRules);
        $this->assertStringContainsString('"8"', (string) $updateRules['kode_ruangan'][4]);
    }

    public function test_ruangan_service_blocks_delete_when_related_count_exists(): void
    {
        $ruangan = new class extends Ruangan
        {
            public function asets(): void
            {
                // Placeholder relasi untuk verifikasi proteksi delete di RuanganService.
            }
        };
        $ruangan->id = 11;
        $ruangan->nama_ruangan = 'Ruang Server';
        $ruangan->setRawAttributes([
            'id' => 11,
            'nama_ruangan' => 'Ruang Server',
            'asets_count' => 4,
        ], true);

        $service = new RuanganService;

        $this->assertFalse($service->delete($ruangan));
    }

    public function test_ruangan_views_render_with_eager_loaded_gedung_and_sqids(): void
    {
        View::share('errors', new ViewErrorBag);

        $gedungOption = new Gedung([
            'kode_gedung' => 'GD-A',
            'nama_gedung' => 'Gedung Utama',
            'jumlah_lantai' => 3,
            'is_active' => true,
        ]);
        $gedungOption->id = 1;

        $ruanganItem = new Ruangan([
            'gedung_id' => 1,
            'kode_ruangan' => 'RG-101',
            'nama_ruangan' => 'Ruang Multimedia',
            'lantai' => 2,
            'kapasitas' => 32,
            'keterangan' => 'Lantai 2 sayap barat',
            'is_active' => true,
        ]);
        $ruanganItem->id = 14;
        $ruanganItem->setRelation('gedung', $gedungOption);

        $paginator = new LengthAwarePaginator(
            items: collect([$ruanganItem]),
            total: 1,
            perPage: 10,
            currentPage: 1,
            options: ['path' => route('admin.master.ruangan.index')]
        );

        $gedungOptions = new EloquentCollection([$gedungOption]);

        $user = $this->makeMockUser(isSuperAdmin: true);
        $this->be($user);

        $sqid = SqidCodec::encode(14);

        $indexHtml = view('admin.master.ruangan.index', [
            'ruangan' => $paginator,
            'gedungOptions' => $gedungOptions,
        ])->render();

        $this->assertStringContainsString('Ruangan', $indexHtml);
        $this->assertStringContainsString('TAMBAH BARU', $indexHtml);
        $this->assertStringContainsString('RG-101', $indexHtml);
        $this->assertStringContainsString('Ruang Multimedia', $indexHtml);
        $this->assertStringContainsString('Gedung Utama', $indexHtml);
        $this->assertStringContainsString($sqid, $indexHtml);
        $this->assertStringContainsString(route('admin.master.ruangan.create'), $indexHtml);
        $this->assertStringContainsString(route('admin.master.ruangan.edit', $ruanganItem), $indexHtml);
        $this->assertStringContainsString(route('admin.master.ruangan.toggle-active', $ruanganItem), $indexHtml);
        $this->assertStringContainsString('fa-ellipsis-v', $indexHtml);
        $this->assertStringContainsString('action-dropdown-menu', $indexHtml);
        $this->assertStringContainsString('delete-button', $indexHtml);

        $createHtml = view('admin.master.ruangan.create', compact('gedungOptions'))->render();
        $this->assertStringContainsString('Create Ruangan', $createHtml);
        $this->assertStringContainsString('select2', $createHtml);
        $this->assertStringContainsString('select2.min.js', $createHtml);
        $this->assertStringContainsString(route('admin.master.ruangan.store'), $createHtml);
        $this->assertStringContainsString('GD-A - Gedung Utama', $createHtml);

        $editHtml = view('admin.master.ruangan.edit', [
            'ruangan' => $ruanganItem,
            'gedungOptions' => $gedungOptions,
        ])->render();
        $this->assertStringContainsString('Perbarui Ruangan', $editHtml);
        $this->assertStringContainsString('Update Data', $editHtml);
        $this->assertStringContainsString(route('admin.master.ruangan.update', $ruanganItem), $editHtml);
        $this->assertStringContainsString($sqid, $editHtml);
    }

    public function test_unauthenticated_and_non_super_admin_requests_to_master_ruangan_are_blocked(): void
    {
        $this->get(route('admin.master.ruangan.index'))
            ->assertRedirect(route('login'));

        Http::fake([
            config('auth.host').'/api/user' => Http::response(['id' => 1], 200),
        ]);

        $nonAdminUser = $this->makeMockUser(isSuperAdmin: false);

        $this->actingAs($nonAdminUser)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.ruangan.index'))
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
            'jumlah_lantai' => 3,
            'is_active' => true,
        ]);
        $gedung->id = 1;

        $ruangan = new Ruangan([
            'gedung_id' => 1,
            'kode_ruangan' => 'RG-201',
            'nama_ruangan' => 'Lab Bahasa',
            'lantai' => 2,
            'kapasitas' => 28,
            'is_active' => true,
        ]);
        $ruangan->id = 19;
        $ruangan->setRelation('gedung', $gedung);

        $mockService = Mockery::mock(RuanganService::class);
        $mockService->shouldReceive('paginate')
            ->once()
            ->andReturn(new LengthAwarePaginator(
                items: collect([$ruangan]),
                total: 1,
                perPage: 10,
                currentPage: 1,
                options: ['path' => route('admin.master.ruangan.index')]
            ));
        $mockService->shouldReceive('getGedungOptions')
            ->once()
            ->andReturn(new EloquentCollection([$gedung]));
        $this->app->instance(RuanganService::class, $mockService);

        $superAdmin = $this->makeMockUser(isSuperAdmin: true);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get(route('admin.master.ruangan.index'))
            ->assertOk()
            ->assertSee('Master Data Ruangan')
            ->assertSee('Menu Utama')
            ->assertSee('Master Sarpras')
            ->assertSee('submenu-master-sarpras')
            ->assertSee('TAMBAH BARU')
            ->assertSee('RG-201')
            ->assertSee('Gedung Satu')
            ->assertSee(SqidCodec::encode(19));

        $regularUser = $this->makeMockUser(isSuperAdmin: false);
        $this->be($regularUser);
        $sidebarForNonAdmin = view('layouts.sidebar')->render();
        $this->assertStringNotContainsString('submenu-master-sarpras', $sidebarForNonAdmin);

        $this->actingAs($superAdmin)
            ->withSession(['access_token' => 'valid-token'])
            ->get('/admin/master/ruangan/invalid-sqid-xyz/edit')
            ->assertNotFound();
    }

    private function makeMockUser(bool $isSuperAdmin): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $isSuperAdmin ? 1 : 2;
        $user->name = $isSuperAdmin ? 'Super Admin' : 'Pengguna Biasa';
        $user->email = $isSuperAdmin ? 'superadmin@primainsani.sch.id' : 'user@primainsani.sch.id';

        $user->shouldReceive('hasRole')
            ->with(RuanganPolicy::ROLE_SUPER_ADMIN)
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('hasAnyRole')
            ->with([RuanganPolicy::ROLE_SUPER_ADMIN])
            ->andReturn($isSuperAdmin);

        $user->shouldReceive('checkPermissionTo')
            ->andReturn(false);

        return $user;
    }
}
