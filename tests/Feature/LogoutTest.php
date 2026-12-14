<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected Role $managerRole;
    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managerRole = Role::create(['id' => 1, 'role' => 'manager']);
        $this->adminRole   = Role::create(['id' => 2, 'role' => 'admin']);
    }

    /** @test */
    public function manager_dan_admin_dapat_logout_dan_sesi_berakhir(): void
    {
        Event::fake();

        foreach ([$this->managerRole->id, $this->adminRole->id] as $roleId) {
            $user = User::factory()->create(['role_id' => $roleId]);

            $this->actingAs($user);
            $response = $this->post('/logout');

            Event::assertDispatched(Logout::class, function ($event) use ($user) {
                return $event->user->is($user) && $event->guard === 'web';
            });

            $response->assertRedirect('/');
            $this->assertGuest();
            $this->get('/home')->assertRedirect('/login');
        }
    }
}
