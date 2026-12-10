<?php

namespace Tests\Feature;

use App\Events\AssignmentCreated;
use App\Jobs\SendAssignmentNotificationJob;
use App\Listeners\SendAssignmentNotificationListener;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use App\Notifications\NewAssignmentNotification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => NewAssignmentNotification::class,
            'data' => ['message' => 'Tugas baru'],
        ]);

        $response = $this->actingAs($otherUser)
            ->post(route('notifications.read', $notification->id));

        $response->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_assignment_notification_payload_does_not_include_student_grades(): void
    {
        $assignment = new Assignment([
            'id' => 1,
            'title' => 'Tugas',
            'due_at' => now(),
        ]);
        $assignment->setRelation('course', new Course(['name' => 'Kelas']));

        $payload = (new NewAssignmentNotification($assignment))->toArray(new User);

        $this->assertArrayNotHasKey('student_grades', $payload);
    }

    public function test_assignment_created_event_uses_a_private_course_channel(): void
    {
        $assignment = new Assignment(['course_id' => 1]);
        $channels = (new AssignmentCreated($assignment))->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
    }

    public function test_notification_work_is_queued_and_failed_jobs_are_persisted(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new SendAssignmentNotificationListener);
        $this->assertSame(3, (new SendAssignmentNotificationJob(new Assignment))->tries);
        $this->assertTrue(Schema::hasTable('failed_jobs'));
    }
}
