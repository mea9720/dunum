<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. المستخدمون (admin, office, user)
        $adminId = DB::table('users')->where('email', 'admin@dunum.local')->value('id');
        if (! $adminId) {
            $adminId = DB::table('users')->insertGetId([
                'name' => 'مدير النظام',
                'email' => 'admin@dunum.local',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $officeId = DB::table('users')->where('email', 'office@dunum.local')->value('id');
        if (! $officeId) {
            $officeId = DB::table('users')->insertGetId([
                'name' => 'مكتب الأفق العقاري',
                'email' => 'office@dunum.local',
                'password' => Hash::make('password123'),
                'role' => 'office',
                'phone' => '0933111222',
                'company_name' => 'مكتب الأفق للتطوير العقاري',
                'company_license' => 'LIC-2026-01',
                'address' => 'حلب',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $userId = DB::table('users')->where('email', 'client@dunum.local')->value('id');
        if (! $userId) {
            $userId = DB::table('users')->insertGetId([
                'name' => 'عميل تجريبي',
                'email' => 'client@dunum.local',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'phone' => '0944111222',
                'address' => 'حلب',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. المحافظة والمنطقة
        $govId = DB::table('governorates')->where('code', 'ALP')->value('id');
        if (! $govId) {
            $govId = DB::table('governorates')->insertGetId([
                'name' => 'حلب',
                'name_en' => 'Aleppo',
                'code' => 'ALP',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $regionId = DB::table('regions')->where('name', 'الجميلية')->value('id');
        if (! $regionId) {
            $regionId = DB::table('regions')->insertGetId([
                'governorate_id' => $govId,
                'name' => 'الجميلية',
                'name_en' => 'Al-Jamiliyah',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

// 3. المؤسسة، المشروع، والكتلة (حسب الأعمدة الفعلية: id, created_at, updated_at)
        $orgId = DB::table('organizations')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $projectId = DB::table('projects')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $blockId = DB::table('blocks')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('master_plans')->insertGetId([
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $customerId = DB::table('customers')->insertGetId([
            'name' => 'سامر الأحمد',
            'phone' => '0955111222',
            'email' => 'samer@example.com',
            'type' => 'individual',
            'notes' => 'مهتم بالقطع السكنية المتاحة',
            'location' => 'حلب',
            'user_id' => $userId,
            'is_suspended' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 5. قطع الأراضي (مضلع تجريبي حول حلب كمثال)
        // ملاحظة: إذا كان عمود geometry من نوع jsonb مؤقتاً نمرر مصفوفة/JSON، أما إذا كان PostGIS geometry فنستخدم ST_GeomFromGeoJSON
        $sampleGeoJson = json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [37.1480, 36.2080],
                [37.1492, 36.2080],
                [37.1492, 36.2090],
                [37.1480, 36.2090],
                [37.1480, 36.2080],
            ]],
        ]);

        $plot1Id = DB::table('plots')->insertGetId([
            'project_id' => $projectId,
            'block_id' => $blockId,
            'governorate_id' => $govId,
            'region_id' => $regionId,
            'user_id' => $officeId,
            'status' => 'available',
            'geometry' => $sampleGeoJson,
            'plot_number' => 'A-101',
            'usage_type' => 'Residential',
            'category' => 'land',
            'building_type' => 'villa',
            'direction' => 'شمالي شرقي',
            'declared_area' => 450.00,
            'calculated_area' => 448.50,
            'price' => 85000.00,
            'images' => json_encode([]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 6. حجز تجريبي على القطعة
        DB::table('plot_reservations')->insert([
            'plot_id' => $plot1Id,
            'user_id' => $userId,
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
            'notes' => 'حجز مبدئي للمعاينة',
            'customer_name' => 'سامر الأحمد',
            'customer_phone' => '0955111222',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}