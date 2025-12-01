<?php

namespace App\Http\Controllers;

use App\Models\LogbookItem;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class LogbookItemController extends Controller
{
    // --- API & HYBRID METHODS ---

    public function index($unit_id, $logbook_id)
    {
        try {
            // Cek apakah logbook ada?
            $logbook = Logbook::find($logbook_id);
            if (!$logbook) {
                if (request()->wantsJson()) return response()->json(['success' => false, 'message' => 'Logbook tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Logbook tidak ditemukan');
            }

            $items = LogbookItem::with('teknisi_user')
                        ->where('logbook_id', $logbook_id)
                        ->orderBy('created_at', 'asc')
                        ->get();

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'data' => $items]);
            }
            
            // Redirect back jika diakses via browser url langsung
            return redirect()->route('logbook.edit.content', ['unit_id' => $unit_id, 'logbook_id' => $logbook_id]);

        } catch (\Exception $e) {
            if (request()->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            return back()->with('errorMessage', 'Gagal memuat items.');
        }
    }

    public function store(Request $request, $unit_id, $logbook_id)
    {
        try {
            // 1. Cek Parent Logbook
            $logbook = Logbook::find($logbook_id);
            if (!$logbook) {
                if ($request->wantsJson()) return response()->json(['success' => false, 'message' => 'Logbook induk tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Logbook tidak ditemukan');
            }

            // 2. Cek Limit 5 Item
            $currentItemsCount = LogbookItem::where('logbook_id', $logbook_id)->count();
            if ($currentItemsCount >= 5) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Maksimal 5 item per logbook.'], 422);
                }
                return redirect()->back()->with('errorMessage', 'Maksimal 5 content per logbook sudah tercapai!');
            }

            // 3. Validasi Input
            $validator = Validator::make($request->all(), [
                'catatan' => 'required|string|min:5|max:1000',
                'tanggal_kegiatan' => 'required|date',
                'tools' => 'required|string|max:255',
                'teknisi' => 'required|integer|exists:users,id',
                'mulai' => 'required',
                'selesai' => 'required',
            ]);

            if ($validator->fails()) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
                }
                return back()->with('errorMessage', $validator->errors()->first())->withInput();
            }

            // 4. Simpan Data
            $logbookItem = new LogbookItem();
            $logbookItem->logbook_id = $logbook_id;
            $logbookItem->catatan = $request->catatan;
            $logbookItem->tanggal_kegiatan = $request->tanggal_kegiatan;
            $logbookItem->tools = $request->tools;
            $logbookItem->teknisi = $request->teknisi;
            $logbookItem->mulai = $request->mulai;
            $logbookItem->selesai = $request->selesai;
            $logbookItem->save();

            // Clear Cache jika ada
            Cache::forget('logbook_items_' . $logbook_id);

            // 5. Response
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Item berhasil ditambahkan',
                    'data' => $logbookItem
                ], 201);
            }

            return redirect()->route('logbook.edit.content', ['unit_id' => $unit_id, 'logbook_id' => $logbook_id])
                             ->with('successMessage', 'Item logbook berhasil ditambahkan!');

        } catch (\Exception $e) {
            Log::error('Store Item Error: ' . $e->getMessage());
            
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->withInput()->with('errorMessage', 'Terjadi kesalahan sistem.');
        }
    }

    public function update(Request $request, $unit_id, $logbook_id, $item_id)
    {
        try {
            // Cek Eksistensi Item
            $logbookItem = LogbookItem::where('logbook_id', $logbook_id)->find($item_id);
            if (!$logbookItem) {
                if ($request->wantsJson()) return response()->json(['success' => false, 'message' => 'Item tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Item tidak ditemukan');
            }

            // Validasi
            $validator = Validator::make($request->all(), [
                'catatan' => 'required|string|min:5|max:1000',
                'tanggal_kegiatan' => 'required|date',
                'tools' => 'required|string|max:255',
                'teknisi' => 'required|integer|exists:users,id',
                'mulai' => 'required',
                'selesai' => 'required',
            ]);

            if ($validator->fails()) {
                if ($request->wantsJson()) return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
                return back()->with('errorMessage', $validator->errors()->first());
            }

            // Update
            $logbookItem->update([
                'catatan' => $request->catatan,
                'tanggal_kegiatan' => $request->tanggal_kegiatan,
                'tools' => $request->tools,
                'teknisi' => $request->teknisi,
                'mulai' => $request->mulai,
                'selesai' => $request->selesai
            ]);

            Cache::forget('logbook_items_' . $logbook_id);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Item berhasil diperbarui',
                    'data' => $logbookItem
                ]);
            }

            return redirect()->route('logbook.edit.content', ['unit_id' => $unit_id, 'logbook_id' => $logbook_id])
                             ->with('successMessage', 'Item logbook berhasil diperbarui!');
                             
        } catch (\Exception $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            return back()->with('errorMessage', 'Gagal update data.');
        }
    }

    public function destroy($unit_id, $logbook_id, $item_id)
    {
        try {
            $logbookItem = LogbookItem::where('logbook_id', $logbook_id)->find($item_id);
            
            if (!$logbookItem) {
                // Return JSON untuk AJAX delete di web/api
                return response()->json(['success' => false, 'message' => 'Item tidak ditemukan'], 404);
            }

            $logbookItem->delete();
            Cache::forget('logbook_items_' . $logbook_id);

            return response()->json([
                'success' => true, 
                'message' => 'Item berhasil dihapus!'
            ]);
            
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()], 500);
        }
    }
    
    // --- HELPER UNTUK MOBILE APP ---
    public function getByTeknisi(Request $request) {
        try {
            $userId = $request->user()->id;
            $items = LogbookItem::where('teknisi', $userId)->with(['logbook.unit'])->latest()->paginate(10);
            return response()->json(['success' => true, 'data' => $items]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    public function teknisiSummary(Request $request) {
        try {
            $userId = $request->user()->id;
            $totalTasks = LogbookItem::where('teknisi', $userId)->count();
            return response()->json(['success' => true, 'data' => ['total_tasks' => $totalTasks]]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}