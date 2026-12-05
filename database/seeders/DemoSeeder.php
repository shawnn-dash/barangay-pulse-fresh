<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\ActivityRegistration;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\BlotterReport;
use App\Models\CommunityReport;
use App\Models\CoordinationMessage;
use App\Models\CoordinationRequest;
use App\Models\FeedbackPost;
use App\Models\FeedbackReply;
use App\Models\FeedbackReport;
use App\Models\HealthAppointment;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Notifier;
use App\Support\ServiceCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sample data for demos and defense day (Phase 8):  php artisan db:seed --class=DemoSeeder
 *
 *  - Local use only: it refuses to run when APP_ENV=production.
 *  - Never touches existing data: it only ADDS rows, and does nothing if demo accounts already exist.
 *  - Every demo account uses an @demo.test address. Nothing is hard-coded: the shared demo password is
 *    DEMO_PASSWORD from .env, or a random one that is printed once at the end of the run.
 *  - The numbers are reproducible (fixed random seed), so a rehearsal looks like the real demo.
 */
class DemoSeeder extends Seeder
{
    private const DOMAIN = '@demo.test';

    private string $password;

    private array $accounts = [];

    /** @var array<int, array{0: Barangay, 1: User}> */
    private array $desks = [];

    private const BARANGAYS = [
        ['name' => 'Barangay Mabini', 'code' => 'DEMO-MAB', 'slug' => 'mabini', 'address' => 'Mabini Street, Poblacion'],
        ['name' => 'Barangay San Roque', 'code' => 'DEMO-SRQ', 'slug' => 'sanroque', 'address' => 'San Roque Road'],
    ];

    private const RESIDENTS = [
        ['Maria Santos', 'resident', 'verified'], ['Jose Dela Cruz', 'resident', 'verified'], ['Ana Reyes', 'resident', 'verified'],
        ['Pedro Garcia', 'resident', 'verified'], ['Liza Mendoza', 'resident', 'verified'], ['Carlo Bautista', 'resident', 'verified'],
        ['Rosa Villanueva', 'resident', 'verified'], ['Miguel Ramos', 'youth', 'verified'], ['Jenny Flores', 'youth', 'verified'],
        ['Noel Castillo', 'resident', 'pending'], ['Tess Aquino', 'resident', 'pending'], ['Ben Navarro', 'resident', 'needs_correction'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder refuses to run in production.');

            return;
        }

        if (User::where('email', 'like', '%'.self::DOMAIN)->exists()) {
            $this->command?->warn('Demo accounts already exist, so nothing was added. (Delete the @demo.test users first to re-seed.)');

            return;
        }

        mt_srand(2026);
        $this->password = (string) (env('DEMO_PASSWORD') ?: Str::password(14, symbols: false));

        // Muted: the history below must not create one notification per row.
        Notifier::muted(fn () => DB::transaction(function () {
            $this->accounts[] = ['Super Admin', 'superadmin'.self::DOMAIN, '(platform)'];
            $this->makeUser('Demo Super Admin', 'superadmin'.self::DOMAIN, User::ROLE_SUPER_ADMIN, null, 'verified');

            foreach (self::BARANGAYS as $i => $config) {
                $this->seedBarangay($config, $i);
            }

            $this->seedCoordination();
        }));

        $this->seedNotifications();

        $this->command?->info('Demo data created. Sign in with these accounts (shared password shown below, once):');
        $this->command?->table(['Role', 'Email', 'Barangay'], $this->accounts);
        $this->command?->warn('Password for every demo account: '.$this->password);
        $this->command?->line('Super Admin and Barangay Admins sign in at /admin/login, residents at /.');
    }

    /** Four conversations between the two demo barangays, in different states, so the Inter-Barangay desk has life. */
    private function seedCoordination(): void
    {
        if (count($this->desks) < 2) {
            return;
        }

        [[$mabini, $mabiniAdmin], [$sanRoque, $sanRoqueAdmin]] = $this->desks;

        // [from, fromAdmin, to, toAdmin, type, priority, subject, body, status, age in days, [[who(0 from|1 to), text], ...]]
        $threads = [
            [$mabini, $mabiniAdmin, $sanRoque, $sanRoqueAdmin, 'resource', 'normal', 'Borrow your water truck for the Saturday clean-up',
                'Good day! Our clean-up drive is this Saturday and our truck is under repair. May we borrow your water truck from 6 AM to noon? We will shoulder the fuel.',
                'accepted', 3, [[1, 'Yes, you can use it. Please pick it up Friday afternoon at our barangay hall.'], [0, 'Thank you! We will send our driver at 3 PM on Friday.']]],
            [$sanRoque, $sanRoqueAdmin, $mabini, $mabiniAdmin, 'joint_activity', 'normal', 'Joint Christmas feeding program',
                'We would like to hold a feeding program for children from both barangays on December 20 at the Mabini covered court. Can your team co-host and help with volunteers?',
                'pending', 1, []],
            [$mabini, $mabiniAdmin, $sanRoque, $sanRoqueAdmin, 'information', 'normal', 'Share your dengue fogging schedule',
                'We are planning our own fogging activity. Could you share how you schedule it per purok and which supplier you use?',
                'completed', 20, [[1, 'We fog every 2 weeks per purok, starting with the areas that had cases. The supplier details are in the attached note we will hand over in person.'], [0, 'Very helpful, thank you. Marking this as completed.']]],
            [$sanRoque, $sanRoqueAdmin, $mabini, $mabiniAdmin, 'assistance', 'urgent', 'Extra tents for the flood evacuation centre',
                'Heavy rain flooded Purok 3. We need 6 tents for the evacuation centre until tomorrow.',
                'declined', 8, [[1, 'Sorry, all of our tents are already out for our own evacuation centre. Please try the municipal DRRMO.']]],
        ];

        foreach ($threads as [$from, $fromAdmin, $to, $toAdmin, $type, $priority, $subject, $body, $status, $age, $replies]) {
            $created = now()->subDays($age)->subHours(random_int(0, 5));

            $request = new CoordinationRequest(['type' => $type, 'priority' => $priority, 'subject' => $subject, 'body' => $body]);
            $request->forceFill([
                'reference_no' => CoordinationRequest::newReference(), 'from_barangay_id' => $from->id, 'to_barangay_id' => $to->id,
                'created_by' => $fromAdmin->id, 'status' => 'pending', 'last_message_barangay_id' => $from->id,
                'last_message_at' => $created, 'created_at' => $created, 'updated_at' => $created,
            ])->save();

            $at = $created->copy();
            $say = function (User $user, string $text, bool $system = false) use ($request, &$at) {
                $at = $at->copy()->addMinutes(random_int(20, 240));
                $message = new CoordinationMessage(['body' => $text]);
                $message->forceFill(['coordination_request_id' => $request->id, 'user_id' => $user->id, 'barangay_id' => $user->barangay_id, 'is_system' => $system, 'created_at' => $at, 'updated_at' => $at])->save();
                $request->forceFill(['last_message_barangay_id' => $user->barangay_id, 'last_message_at' => $at])->save();
            };

            if ($status !== 'pending') {
                $verb = ['accepted' => 'accepted this request', 'completed' => 'accepted this request', 'declined' => 'declined this request'][$status];
                $request->forceFill(['status' => $status === 'completed' ? 'accepted' : $status, 'responded_by' => $toAdmin->id, 'responded_at' => $created->copy()->addHours(3)])->save();
                $say($toAdmin, $toAdmin->name.' ('.$to->name.') '.$verb.'.', true);
            }

            foreach ($replies as [$who, $text]) {
                $say($who === 0 ? $fromAdmin : $toAdmin, $text);
            }

            if ($status === 'completed') {
                $request->forceFill(['status' => 'completed', 'closed_at' => $at->copy()->addMinutes(5)])->save();
                $say($fromAdmin, $fromAdmin->name.' ('.$from->name.') marked this request as completed.', true);
            } elseif ($status === 'declined') {
                $request->forceFill(['closed_at' => $at])->save();
            }

            ActivityLog::record('coordination.sent', "Sent request {$request->reference_no} to {$to->name}: {$subject}", $request, $from->id, $fromAdmin->id);
        }
    }

    private function seedBarangay(array $config, int $index): void
    {
        $barangay = new Barangay([
            'name' => $config['name'], 'code' => $config['code'], 'municipality' => 'Surigao City', 'province' => 'Surigao del Norte',
            'address' => $config['address'], 'contact_number' => '09170000000', 'contact_email' => $config['slug'].self::DOMAIN,
        ]);
        $barangay->status = Barangay::STATUS_ACTIVE;
        $barangay->save();

        $admin = $this->makeUser('Admin '.Str::after($config['name'], 'Barangay '), 'admin.'.$config['slug'].self::DOMAIN, User::ROLE_ADMIN, $barangay, 'verified');
        $this->accounts[] = ['Barangay Admin', $admin->email, $barangay->name];
        $this->desks[] = [$barangay, $admin];

        // The first barangay is the "busy" one for the demo; the second is smaller to show data isolation.
        $residents = [];
        foreach (self::RESIDENTS as $n => [$name, $role, $verification]) {
            if ($index === 1 && $n >= 7) {
                break;
            }
            $email = Str::slug($name, '.').'.'.$config['slug'].self::DOMAIN;
            $resident = $this->makeUser($name, $email, $role, $barangay, $verification, 'Purok '.(($n % 4) + 1));
            $residents[] = $resident;
            if ($n < 2 || ($role === 'youth' && $n === 7)) {
                $this->accounts[] = [$role === 'youth' ? 'Youth member' : 'Resident ('.$verification.')', $email, $barangay->name];
            }
        }
        $verified = collect($residents)->filter(fn (User $u) => $u->verification_status === 'verified')->values();

        $this->seedTransactions($barangay, $admin, $verified, $index === 0 ? 1.0 : 0.45);
        $this->seedContent($barangay, $admin, $verified);

        ActivityLog::record('demo.seeded', 'Demo data loaded for '.$barangay->name.'.', $barangay, $barangay->id, $admin->id);
        ActivityLog::record('resident.verified', 'Verified '.$verified->first()->name.'.', $verified->first(), $barangay->id, $admin->id);
        ActivityLog::record('announcement.published', 'Published an announcement.', null, $barangay->id, $admin->id);
    }

    private function makeUser(string $name, string $email, string $role, ?Barangay $barangay, string $verification, ?string $purok = null): User
    {
        // Mass-assignable fields via the constructor; privileged ones explicitly, exactly like the real code paths.
        $user = new User(['name' => $name, 'email' => $email, 'password' => $this->password, 'phone' => '09'.random_int(100000000, 999999999), 'purok' => $purok, 'address' => $purok ? $purok.', '.$barangay?->name : null, 'birthdate' => now()->subYears($role === 'youth' ? random_int(16, 24) : random_int(26, 68))->subDays(random_int(0, 300))]);
        $user->role = $role;
        $user->barangay_id = $barangay?->id;
        $user->is_approved = true;
        $user->is_active = true;
        $user->verification_status = $verification;
        $user->verified_at = $verification === 'verified' ? now()->subDays(random_int(10, 60)) : null;
        $user->verification_note = $verification === 'needs_correction' ? 'Please upload a clearer birth date.' : null;
        $user->must_change_password = false;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    /** Roughly six months of requests, reports and appointments in believable statuses. */
    private function seedTransactions(Barangay $barangay, User $admin, $residents, float $volume): void
    {
        $count = (int) round(46 * $volume);
        $serviceTypes = array_keys(ServiceCatalog::TYPES);

        for ($i = 0; $i < $count; $i++) {
            $resident = $residents[$i % $residents->count()];
            // More recent months are busier; the last few items are always recent so the queue and "Needs attention" are populated.
            $age = $i < 8 ? random_int(0, 6) : (int) round(pow(mt_rand() / mt_getrandmax(), 1.15) * 175);
            $created = now()->subDays($age)->subMinutes(random_int(0, 900));
            $kind = ['service', 'service', 'blotter', 'health', 'report'][$i % 5];

            match ($kind) {
                'service' => $this->service($barangay, $admin, $resident, $created, $serviceTypes[$i % count($serviceTypes)]),
                'blotter' => $this->blotter($barangay, $admin, $resident, $created),
                'health' => $this->health($barangay, $admin, $resident, $created),
                'report' => $this->report($barangay, $admin, $resident, $created),
            };
        }
    }

    private function pick(array $weighted, int $ageDays): string
    {
        // Old items are mostly finished, new ones mostly waiting.
        $key = $ageDays > 20 ? 'old' : 'new';
        $pool = $weighted[$key];

        return $pool[array_rand($pool)];
    }

    private function save($record, User $resident, Barangay $barangay, string $prefix, $created, string $status, User $admin, ?string $remarks = null, array $extra = []): void
    {
        $record->forceFill(['reference_no' => $record::newReference($prefix), 'barangay_id' => $barangay->id, 'user_id' => $resident->id, 'status' => $status, 'created_at' => $created, 'updated_at' => $created] + $extra);

        if ($status !== 'pending' && $status !== 'cancelled') {
            $handled = $created->copy()->addMinutes(random_int(90, 60 * 40));
            if ($handled->gt(now())) {
                $handled = now()->subMinutes(random_int(5, 60));
            }
            $record->forceFill(['handled_by' => $admin->id, 'handled_at' => $handled, 'admin_remarks' => $remarks, 'updated_at' => $handled]);
        }

        $record->save();
        $record->recordStatus(null, 'pending', null, $resident);
        if ($status !== 'pending') {
            $record->recordStatus('pending', $status, $remarks, $status === 'cancelled' ? $resident : $admin);
        }
    }

    private function service(Barangay $b, User $admin, User $resident, $created, string $type): void
    {
        $catalog = ServiceCatalog::TYPES[$type];
        $age = (int) $created->diffInDays(now());
        $status = $this->pick(['old' => ['completed', 'completed', 'approved', 'rejected', 'cancelled'], 'new' => ['pending', 'pending', 'under_review', 'approved']], $age);

        $this->save(new ServiceRequest([
            'service_type' => $type, 'purpose' => $catalog['purposes'][0], 'copies' => 1,
            'details' => $catalog['details_required'] ? 'Mabini Sari-Sari Store, Purok 2' : null,
            'monthly_income' => $catalog['income'] ? 6500 : null, 'household_members' => $catalog['income'] ? 5 : null,
        ]), $resident, $b, $catalog['prefix'], $created, $status, $admin, $status === 'rejected' ? 'Incomplete requirements. Please re-apply with a valid ID.' : null);
    }

    private function blotter(Barangay $b, User $admin, User $resident, $created): void
    {
        $age = (int) $created->diffInDays(now());
        $status = $this->pick(['old' => ['resolved', 'resolved', 'dismissed', 'scheduled'], 'new' => ['pending', 'pending', 'under_review', 'scheduled']], $age);
        $types = BlotterReport::INCIDENT_TYPES;

        $this->save(new BlotterReport([]), $resident, $b, 'BLT', $created, $status, $admin,
            in_array($status, ['resolved', 'dismissed'], true) ? 'Settled during mediation at the barangay hall.' : null,
            [
                'incident_type' => $types[array_rand($types)], 'incident_date' => $created->copy()->subDay()->format('Y-m-d'), 'incident_time' => '20:15',
                'location' => 'Purok '.random_int(1, 4).' main road', 'description' => 'Resident reported a dispute that needs the barangay to mediate between both parties.',
                'respondent_name' => 'Neighbour (name on file)', 'hearing_at' => $status === 'scheduled' ? now()->addDays(random_int(2, 9))->setTime(14, 0) : null,
            ]);
    }

    private function health(Barangay $b, User $admin, User $resident, $created): void
    {
        $age = (int) $created->diffInDays(now());
        $status = $this->pick(['old' => ['completed', 'completed', 'approved', 'rejected'], 'new' => ['pending', 'pending', 'approved', 'rescheduled']], $age);
        $services = HealthAppointment::SERVICES;
        $scheduled = in_array($status, ['approved', 'rescheduled', 'completed'], true);

        $this->save(new HealthAppointment([]), $resident, $b, 'HLT', $created, $status, $admin, $status === 'rejected' ? 'No slots left on that day.' : null, [
            'service_type' => $services[array_rand($services)], 'preferred_date' => $created->copy()->addDays(3)->format('Y-m-d'), 'preferred_time' => ['morning', 'afternoon'][random_int(0, 1)],
            'concern' => 'Routine visit.', 'scheduled_date' => $scheduled ? $created->copy()->addDays(4)->format('Y-m-d') : null, 'scheduled_time' => $scheduled ? '09:00' : null,
        ]);
    }

    private function report(Barangay $b, User $admin, User $resident, $created): void
    {
        $age = (int) $created->diffInDays(now());
        $status = $this->pick(['old' => ['resolved', 'resolved', 'rejected', 'in_progress'], 'new' => ['pending', 'pending', 'under_review', 'in_progress']], $age);
        $titles = ['Broken streetlight near the chapel' => 'Streetlight or electricity', 'Garbage not collected for a week' => 'Garbage and sanitation', 'Drainage overflowing in Purok 2' => 'Road and infrastructure', 'Stray dogs near the school' => 'Other'];
        $title = array_rand($titles);

        $this->save(new CommunityReport([]), $resident, $b, 'RPT', $created, $status, $admin,
            in_array($status, ['resolved', 'rejected'], true) ? 'Handled by the barangay maintenance team.' : null,
            ['category' => $titles[$title], 'title' => $title, 'description' => 'This has been a problem for several days and affects many households nearby.', 'location' => 'Purok '.random_int(1, 4)]);
    }

    private function seedContent(Barangay $barangay, User $admin, $residents): void
    {
        foreach ([
            ['Water interruption this Saturday', 'Advisory', true, 'published', null, 'Water supply will be interrupted from 8 AM to 2 PM for pipe repairs. Please store water ahead.'],
            ['Free medical mission', 'Health', false, 'published', null, 'Free check-ups, vitamins and blood pressure monitoring at the barangay hall lobby.'],
            ['Purok 2 clean-up reminder', 'Environment', false, 'published', 'Purok 2', 'Residents of Purok 2, please bring gloves and sacks for the Saturday clean-up.'],
            ['Draft: Holiday schedule', 'Community', false, 'draft', null, 'Office hours during the holidays, to be finalised.'],
        ] as $n => [$title, $category, $urgent, $status, $purok, $body]) {
            $a = new Announcement(['title' => $title, 'body' => $body, 'category' => $category, 'audience_purok' => $purok, 'is_urgent' => $urgent]);
            $a->forceFill(['barangay_id' => $barangay->id, 'author_id' => $admin->id, 'status' => $status, 'published_at' => $status === 'published' ? now()->subDays($n * 2 + 1) : null])->save();
        }

        $events = [
            ['Community clean-up drive', 'Community Service', 'open', now()->addDays(4)->setTime(7, 0), 40],
            ['Youth basketball league', 'Sports', 'youth', now()->addDays(9)->setTime(15, 0), 20],
            ['Livelihood workshop: soap making', 'Livelihood', 'open', now()->subDays(12)->setTime(9, 0), 25],
        ];
        foreach ($events as $n => [$title, $category, $participation, $starts, $capacity]) {
            $act = new Activity(['title' => $title, 'category' => $category, 'participation' => $participation, 'starts_at' => $starts, 'ends_at' => $starts->copy()->addHours(4), 'venue' => 'Barangay Covered Court', 'description' => 'Open to all qualified residents of the barangay. Please arrive 15 minutes early.', 'capacity' => $capacity]);
            $act->forceFill(['barangay_id' => $barangay->id, 'created_by' => $admin->id, 'status' => 'published', 'published_at' => now()->subDays(14)])->save();

            foreach ($residents->take($n === 2 ? 6 : 5) as $resident) {
                if ($participation === 'youth' && $resident->role !== User::ROLE_YOUTH) {
                    continue;
                }
                $past = $starts->lt(now());
                ActivityRegistration::forceCreate([
                    'reference_no' => ActivityRegistration::newReference(), 'activity_id' => $act->id, 'user_id' => $resident->id, 'barangay_id' => $barangay->id,
                    'status' => $past ? ['attended', 'attended', 'absent'][array_rand([1, 2, 3])] : 'registered',
                ]);
            }
        }

        foreach ([
            ['Covered court roofing', 'Building', 250000, 'ongoing', 60, 'Roof trusses installed; sheeting starts next week.'],
            ['Drainage canal desilting', 'Drainage', 90000, 'completed', 100, 'Completed and inspected by the barangay council.'],
            ['Solar streetlights, Purok 3', 'Lighting', 180000, 'planned', 0, 'Procurement is underway.'],
        ] as [$title, $category, $budget, $phase, $progress, $note]) {
            $p = new Project(['title' => $title, 'description' => 'A barangay infrastructure project funded by the local development fund.', 'location' => 'Purok '.random_int(1, 4), 'category' => $category, 'budget' => $budget, 'fund_source' => 'Local Development Fund', 'start_date' => now()->subDays(40), 'target_date' => now()->addDays(30)]);
            $p->forceFill(['barangay_id' => $barangay->id, 'created_by' => $admin->id, 'phase' => $phase, 'progress' => $progress, 'status' => 'published', 'published_at' => now()->subDays(30), 'completed_on' => $phase === 'completed' ? now()->subDays(5)->toDateString() : null])->save();
            if ($progress > 0) {
                ProjectUpdate::forceCreate(['project_id' => $p->id, 'user_id' => $admin->id, 'progress' => $progress, 'phase' => $phase, 'note' => $note]);
            }
        }

        $posts = [
            ['concern', 'The basketball court lights are off every evening. Can this be fixed?', null, 'open'],
            ['appreciation', 'Thank you to the health workers for the quick check-up last week!', 5, null],
            ['suggestion', 'Please add a schedule board outside the barangay hall.', null, 'in_review'],
            ['feedback', 'Services are faster now that requests can be filed online.', 4, null],
        ];
        foreach ($posts as $n => [$type, $message, $rating, $status]) {
            $post = new FeedbackPost(['type' => $type, 'message' => $message, 'rating' => $rating, 'is_anonymous' => $n === 0]);
            $post->forceFill(['barangay_id' => $barangay->id, 'user_id' => $residents[$n % $residents->count()]->id, 'status' => $status])->save();
            if ($n === 2) {
                FeedbackReply::forceCreate(['feedback_post_id' => $post->id, 'user_id' => $admin->id, 'body' => 'Noted. We will post the weekly schedule starting next month.', 'is_official' => true]);
            }
            if ($n === 3) {
                FeedbackReport::forceCreate(['feedback_post_id' => $post->id, 'user_id' => $residents[0]->id, 'reason' => 'Possible spam']);
            }
        }
    }

    /** A few unread items, so the sidebar red numbers have something to show on demo day. */
    private function seedNotifications(): void
    {
        foreach (Barangay::where('code', 'like', 'DEMO-%')->get() as $barangay) {
            foreach ([ServiceRequest::class, BlotterReport::class, HealthAppointment::class, CommunityReport::class] as $class) {
                $class::query()->with('user')->where('barangay_id', $barangay->id)->where('status', 'pending')
                    ->latest('id')->limit(2)->get()
                    ->each(fn ($record) => $record->user ? Notifier::transactionSubmitted($record, $record->user) : null);
            }

            $handled = ServiceRequest::query()->with('handler')->where('barangay_id', $barangay->id)
                ->whereNotNull('handled_by')->latest('id')->first();
            if ($handled?->handler) {
                Notifier::transactionUpdated($handled, $handled->status, $handled->handler);
            }

            $announcement = Announcement::query()->where('barangay_id', $barangay->id)->published()->latest('id')->first();
            if ($announcement) {
                Notifier::contentPublished($announcement);
            }
        }
    }
}
