<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('festival_card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image_path');
            $table->decimal('text_y_percent', 5, 2)->default(56.84);
            $table->decimal('text_x_percent', 5, 2)->default(50.00);
            $table->string('text_align', 16)->default('center');
            $table->string('text_color', 16)->default('#3a1042');
            $table->string('font_family', 32)->default('PlayfairDisplay');
            $table->decimal('font_size_percent', 5, 2)->default(3.60);
            $table->decimal('max_width_percent', 5, 2)->default(53.00);
            $table->text('default_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Seed the initial verified Dhanteras 2026 template for instant backward compatibility
        DB::table('festival_card_templates')->insert([
            'name' => 'Dhanteras Festive Gold',
            'slug' => 'dhanteras-festive-gold',
            'image_path' => 'images/festival-templates/dhanteras_clean.png',
            'text_y_percent' => 56.84,
            'text_x_percent' => 50.00,
            'text_align' => 'center',
            'text_color' => '#3a1042',
            'font_family' => 'PlayfairDisplay',
            'font_size_percent' => 3.60,
            'max_width_percent' => 53.00,
            'default_message' => "Wishing you a very Happy Dhanteras, {doctor_name}! May this auspicious occasion bring good health, prosperity and happiness to you and your loved ones. ✨\n\nWarm regards,\nExponit Labs",
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('festival_card_templates');
    }
};
