<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Tambah template dari halaman admin/templates, memakai add_strip.py sebagai mesin
 * (logika deteksi lubang + bersihkan chroma hijau sama dengan versi terminal).
 */
class TemplateStripController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'frame' => 'required|file|mimes:png|max:20480', // 20 MB
        ]);

        $name = $request->input('name');
        $slug = Str::slug($name);
        if ($slug === '') {
            return response()->json(['error' => 'Nama template tidak valid.'], 422);
        }

        $dir = storage_path('app/tmp-frames');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $tmp = $dir . '/' . $slug . '.png';
        $request->file('frame')->move($dir, $slug . '.png');

        $r = $this->runPython($tmp, $name, ['--json']);
        @unlink($tmp);
        if (!$r['ok']) {
            return response()->json(['error' => $r['error']], 422);
        }

        $q = DB::table('templates')->where('frame_image', "frames/{$r['slug']}.png");
        $data = [
            'name'        => $r['name'],
            'layout_type' => $r['layout'],
            'frame_image' => "frames/{$r['slug']}.png",
            'slots'       => json_encode($r['slots']),
            'updated_at'  => now(),
        ];
        $existed = $q->exists();
        $existed ? $q->update($data) : DB::table('templates')->insert($data + ['created_at' => now()]);

        Artisan::call('optimize:clear');

        return response()->json([
            'message' => ($existed ? 'Berhasil memperbarui template ' : 'Berhasil menambahkan template ')
                         . $r['name'] . ' (' . $r['layout'] . ', ' . count($r['slots']) . ' lubang)',
        ]);
    }

    private function runPython(string $file, string $name, array $flags): array
    {
        $cmd = array_merge([env('PYTHON_BIN', 'python3'), base_path('add_strip.py'), $file, $name], $flags);
        $p = new Process($cmd, base_path(), null, null, 120);
        $p->run();

        if (!$p->isSuccessful()) {
            $err = trim($p->getErrorOutput() ?: $p->getOutput());
            return ['ok' => false, 'error' => $err ?: 'Script Python gagal dijalankan.'];
        }
        foreach (explode("\n", $p->getOutput()) as $line) {
            if (str_starts_with($line, 'RESULT:')) {
                return ['ok' => true] + json_decode(substr($line, 7), true);
            }
        }
        return ['ok' => false, 'error' => 'Output script tidak dikenali.'];
    }
}