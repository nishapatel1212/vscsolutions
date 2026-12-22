<?php

namespace Tests\Feature;

use App\Models\ServiceJob;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function staffUser(): User
    {
        Permission::firstOrCreate(['name' => 'manage-jobs', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo('manage-jobs');

        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin+' . uniqid() . '@example.com',
            'password' => bcrypt('password12345'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_an_active_worker_can_be_assigned_to_a_job(): void
    {
        $user = $this->staffUser();

        $job = ServiceJob::create([
            'title' => 'Switchboard upgrade',
            'scheduled_date' => now()->addDay()->format('Y-m-d'),
            'status' => 'scheduled',
        ]);

        $worker = Worker::create([
            'name' => 'Sam Sparky',
            'phone' => '0400111222',
            'role' => 'electrician',
            'status' => 'active',
        ]);

        $this->actingAs($user, 'web')
            ->post(route('jobs.assignWorker', $job->id), [
                'worker_id' => $worker->id,
                'date' => $job->scheduled_date->format('Y-m-d'),
                'start_time' => '09:00',
                'hours' => 4,
                'pay_rate' => 55,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('job_worker', [
            'job_id' => $job->id,
            'worker_id' => $worker->id,
            'hours' => 4,
        ]);

        $job->refresh();
        $this->assertCount(1, $job->workers);
    }

    public function test_an_applicant_who_is_not_active_cannot_be_assigned(): void
    {
        $user = $this->staffUser();

        $job = ServiceJob::create([
            'title' => 'Switchboard upgrade',
            'scheduled_date' => now()->addDay()->format('Y-m-d'),
            'status' => 'scheduled',
        ]);

        $applicant = Worker::create([
            'name' => 'Not Yet Approved',
            'phone' => '0400999888',
            'role' => 'electrician',
            'status' => 'applicant',
        ]);

        $this->actingAs($user, 'web')
            ->post(route('jobs.assignWorker', $job->id), [
                'worker_id' => $applicant->id,
                'date' => $job->scheduled_date->format('Y-m-d'),
            ])
            ->assertStatus(404);
    }
}
