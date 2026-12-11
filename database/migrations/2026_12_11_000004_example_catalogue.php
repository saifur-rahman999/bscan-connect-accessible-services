<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', fn (Blueprint $table) => $table->boolean('is_example')->default(false));
        $this->rebuildPublicView(true);

        DB::transaction(function () {
            $legacy = DB::table('organizations')
                ->where('name', 'Fictional Dhaka Learning Centre (demo)')
                ->where('name_bn', 'কাল্পনিক ঢাকা শিক্ষা কেন্দ্র (নমুনা)');
            foreach ($legacy->pluck('id') as $organization) {
                $this->refreshExample($organization);
            }
        });
    }

    public function down(): void
    {
        $this->rebuildPublicView(false);
        Schema::table('organizations', fn (Blueprint $table) => $table->dropColumn('is_example'));
    }

    private function rebuildPublicView(bool $includeExamples): void
    {
        $definition = strstr(file_get_contents(database_path('schema.sql')), 'CREATE VIEW public_offerings AS');
        if ($includeExamples) {
            $definition = str_replace('g.name AS provider', 'g.is_example, g.name AS provider', $definition);
        }
        DB::statement('DROP VIEW IF EXISTS public_offerings');
        DB::statement($definition);
    }

    private function refreshExample(int $organization): void
    {
        DB::table('organizations')->where('id', $organization)->update([
            'name' => 'Mirpur Community Resource Centre', 'name_bn' => 'মিরপুর কমিউনিটি রিসোর্স সেন্টার', 'is_example' => true,
        ]);
        $places = DB::table('places')->where('organization_id', $organization);
        foreach (['East' => 'পূর্ব শাখা', 'West' => 'পশ্চিম শাখা'] as $branch => $branchBn) {
            (clone $places)->where('name', $branch.' Branch (demo)')->where('name_bn', $branchBn.' (নমুনা)')
                ->update(['name' => $branch.' Branch', 'name_bn' => $branchBn]);
        }
        (clone $places)->where('address', 'Fictional address in Mirpur')->update(['address' => 'Mirpur, Dhaka']);
        (clone $places)->where('entrance', 'East-side entrance described for demonstration.')->update(['entrance' => 'East-side entrance.']);

        $terms = App\Support\Catalogue::terms();
        foreach (require database_path('example-services.php') as $key => [$titles, $description, $descriptionBn, $booking]) {
            $subcategory = isset($terms['entertainment'][$key]) ? $key : null;
            $oldTitles = match (true) {
                $key === 'training', $key === 'education' => $titles,
                $subcategory !== null => $terms['entertainment'][$subcategory],
                default => [$terms['categories'][$key][0].' programme', $terms['categories'][$key][1].' কর্মসূচি'],
            };
            $service = DB::table('services')->where('organization_id', $organization)
                ->where('title', $oldTitles[0].' (demo)')->where('title_bn', $oldTitles[1].' (নমুনা)')->first();
            if (!$service) {
                continue;
            }
            $updates = ['title' => $titles[0], 'title_bn' => $titles[1]];
            if (in_array($service->details, ['Fictional listing for the defense.', 'This is a sample service listing.'], true)) {
                $updates['details'] = $description;
            }
            if (in_array($service->details_bn, ['উপস্থাপনার জন্য কাল্পনিক তথ্য।', 'এটি একটি নমুনা সেবার তথ্য।'], true)) {
                $updates['details_bn'] = $descriptionBn;
            }
            DB::table('services')->where('id', $service->id)->update($updates);
            DB::table('offerings')->where('service_id', $service->id)->whereNull('booking')->update(['booking' => $booking]);
        }
    }
};
