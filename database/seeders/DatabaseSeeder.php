<?php

namespace Database\Seeders;

use App\Enums\MembershipRole;
use App\Models\OpeningHour;
use App\Models\Organization;
use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $editor = User::factory()->create([
            'name' => 'Sam Rivera',
            'email' => 'sam@example.com',
        ]);

        $admin = User::factory()->create([
            'name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
        ]);

        $this->seedCoffeeTruck($owner, $admin, $editor);
        $this->seedBakery($owner);
        $this->seedUnrelatedBusiness();
    }

    /**
     * A mobile business: no storefront, trades from markets and events.
     */
    private function seedCoffeeTruck(User $owner, User $admin, User $editor): void
    {
        $coffee = Organization::factory()->create([
            'name' => 'Red Truck Coffee',
            'slug' => 'red-truck-coffee',
            'description' => 'Small-batch coffee from a converted fire truck.',
        ]);

        $coffee->memberships()->createMany([
            ['user_id' => $owner->id, 'role' => MembershipRole::Owner],
            ['user_id' => $admin->id, 'role' => MembershipRole::Admin],
            ['user_id' => $editor->id, 'role' => MembershipRole::Editor],
        ]);

        $market = Place::factory()->popup()->for($coffee)->create([
            'name' => 'Saturday farmers market',
            'city' => 'Portland',
            'state' => 'OR',
            'timezone' => 'America/Los_Angeles',
            'is_primary' => true,
            'notes' => 'Look for the red truck near the east entrance.',
        ]);

        $this->addHours($market, '07:00:00', '13:00:00', closedDays: [0, 1, 2, 3, 4, 5]);

        $office = Place::factory()->online()->for($coffee)->create([
            'name' => 'Online orders',
            'timezone' => 'America/Los_Angeles',
        ]);

        $this->addHours($office, '00:00:00', '23:59:00', closedDays: []);
    }

    /**
     * A traditional business: one storefront with regular opening hours.
     */
    private function seedBakery(User $owner): void
    {
        $bakery = Organization::factory()->create([
            'name' => 'Blue Door Bakery',
            'slug' => 'blue-door-bakery',
            'description' => 'Sourdough, pastries, and very good coffee cake.',
        ]);

        $bakery->memberships()->create([
            'user_id' => $owner->id,
            'role' => MembershipRole::Owner,
        ]);

        $storefront = Place::factory()->primary()->for($bakery)->create([
            'name' => 'Main street storefront',
            'address_line1' => '418 Main St',
            'city' => 'Portland',
            'state' => 'OR',
            'postal_code' => '97204',
            'country' => 'US',
            'timezone' => 'America/Los_Angeles',
        ]);

        $this->addHours($storefront, '06:30:00', '15:00:00', closedDays: [0, 1]);
    }

    /**
     * Belongs to nobody in the seed, so it should never appear in the test user's list.
     */
    private function seedUnrelatedBusiness(): void
    {
        $diner = Organization::factory()->create([
            'name' => "Someone Else's Diner",
            'slug' => 'someone-elses-diner',
            'description' => 'Used to check that businesses stay private to their members.',
        ]);

        $diner->memberships()->create([
            'user_id' => User::factory()->create()->id,
            'role' => MembershipRole::Owner,
        ]);

        Place::factory()->primary()->for($diner)->create();
    }

    /**
     * @param  list<int>  $closedDays  Days the place does not trade, where 0 is Sunday.
     */
    private function addHours(Place $place, string $opens, string $closes, array $closedDays): void
    {
        foreach (range(0, 6) as $dayOfWeek) {
            if (in_array($dayOfWeek, $closedDays, true)) {
                OpeningHour::factory()->closed()->for($place)->create([
                    'day_of_week' => $dayOfWeek,
                ]);

                continue;
            }

            OpeningHour::factory()->for($place)->create([
                'day_of_week' => $dayOfWeek,
                'opens_at' => $opens,
                'closes_at' => $closes,
            ]);
        }
    }
}
