<?php

namespace Database\Seeders;

use App\Enums\WorkflowStatus;
use App\Models\User;
use App\Models\Workflow;
use App\Services\Workflow\DraftService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds a demo account with workflows produced by the real drafter, so what the
 * app shows is what the parser actually does with those sentences.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::updateOrCreate(
            ['email' => 'demo@workflow.test'],
            ['name' => 'Abdallah Elhasany', 'password' => Hash::make('password'), 'role' => User::ROLE_MEMBER],
        );

        User::updateOrCreate(
            ['email' => 'admin@workflow.test'],
            ['name' => 'Mariam Admin', 'password' => Hash::make('password'), 'role' => User::ROLE_ADMIN],
        );

        $drafts = app(DraftService::class);

        $seeds = [
            [
                'request' => 'any invoice over 5000 needs my approval then finance checks it',
                'name' => 'Invoice approval over 5,000',
                'activate' => true,
            ],
            [
                'request' => 'when a contract is submitted, legal reviews it, then I approve it, then notify the sales team',
                'name' => 'Contract review and approval',
                'activate' => true,
            ],
            [
                'request' => 'لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه',
                'name' => 'ترحيب بالعملاء الجدد',
                'activate' => true,
            ],
            [
                'request' => 'when a support ticket is created, notify the team on slack, and escalate if the customer is angry',
                'name' => 'Support ticket triage',
                'activate' => false,
            ],
            [
                'request' => 'لو المصروف أكتر من 10000 لازم موافقة المدير المالي وبعدها يتم تحويله للحسابات',
                'name' => 'موافقة المصروفات الكبيرة',
                'activate' => false,
            ],
        ];

        foreach ($seeds as $seed) {
            $exists = Workflow::query()
                ->where('user_id', $demo->id)
                ->where('source_text', $seed['request'])
                ->exists();

            if ($exists) {
                continue;
            }

            $workflow = $drafts->create($demo, $seed['request']);
            $workflow->name = $seed['name'];
            $workflow->save();

            if ($seed['activate']) {
                $workflow->forceFill([
                    'status' => WorkflowStatus::Active,
                    'activated_at' => now()->subDays(2),
                ])->save();
            }
        }
    }
}
