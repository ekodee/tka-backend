<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Question;
use App\Models\Option;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $student = User::firstOrCreate(
            ['email' => 'siswa@tka.com'],
            [
                'name' => 'Siswa Pejuang TKA',
                'password' => bcrypt('password123'),
                'total_points' => 0,
            ]
        );

        $this->command->info('User siswa@tka.com berhasil dibuat!');

        $category = Category::firstOrCreate(
            ['slug' => 'penalaran-kuantitatif'],
            ['name' => 'Penalaran Kuantitatif']
        );

        $this->command->info('Kategori TKA berhasil dibuat!');

        if ($category->questions()->count() === 0) {
            for ($i = 1; $i <= 20; $i++) {
                $question = Question::create([
                    'category_id' => $category->id,
                    'question' => "Ini adalah contoh soal simulasi TKA nomor {$i}. Manakah dari pernyataan berikut yang paling tepat merepresentasikan logika deduktif?",
                ]);

                $correctIndex = rand(0, 3);
                $abjad = ['A', 'B', 'C', 'D'];

                foreach ($abjad as $index => $label) {
                    Option::create([
                        'question_id' => $question->id,
                        'option_text' => "Pilihan {$label} untuk soal {$i} (Jawaban simulasi)",
                        'is_correct' => ($index === $correctIndex),
                    ]);
                }
            }
            $this->command->info('20 Soal dan Pilihan Jawaban berhasil di-generate!');
        } else {
            $this->command->info('Soal sudah ada, skip generate soal.');
        }
    }
}
