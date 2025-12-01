<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\Unit;
use App\Models\LogbookItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LogbookController extends Controller
{
    // --- FITUR UTAMA (HYBRID) ---

    public function index($unit_id)
    {
        try {
            $unit = Unit::find($unit_id);
            if (!$unit) {
                return redirect()->route('dashboard')->with('errorMessage', 'Unit tidak ditemukan.');
            }

            $logbooks = Logbook::where('unit_id', $unit_id)->latest()->get();
            return view('logbook.index', compact('unit', 'logbooks'));
        } catch (\Exception $e) {
            return back()->with('errorMessage', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function apiIndex(Request $request)
    {
        try {
            $query = Logbook::query();

            // Filter optional
            if ($request->has('unit_id') && $request->unit_id != null) {
                $query->where('unit_id', $request->unit_id);
            }
            if ($request->has('date')) {
                $query->whereDate('date', $request->date);
            }

            $logbooks = $query->with('unit', 'createdBy')->latest()->get();

            return response()->json([
                'success' => true,
                'message' => 'Data Logbook berhasil diambil',
                'count'   => $logbooks->count(),
                'data'    => $logbooks
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request, $unit_id)
    {
        try {
            // 1. Validasi Input Manual
            $validator = Validator::make($request->all(), [
                'nameWithTitle' => 'required|string|min:5|max:64',
                'dateWithTitle' => 'required|date',
                'radio_shift'   => 'required|in:1,2,3',
            ]);

            // 2. Cek Validasi
            if ($validator->fails()) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validasi gagal',
                        'errors'  => $validator->errors()
                    ], 422);
                }
                return back()->with('errorMessage', $validator->errors()->first())->withInput();
            }

            // 3. Cek Unit Ada/Tidak
            $unit = Unit::find($unit_id);
            if (!$unit) {
                if ($request->wantsJson()) return response()->json(['success' => false, 'message' => 'Unit tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Unit ID tidak valid');
            }

            // 4. Proses Simpan
            $logbook = new Logbook();
            $logbook->unit_id = $unit_id;
            $logbook->judul = $request->nameWithTitle;
            $logbook->date = $request->dateWithTitle; 
            $logbook->shift = $request->radio_shift;
            $logbook->created_by = auth()->id(); 
            $logbook->is_approved = 0; 
            $logbook->save();

            // 5. Kirim Notifikasi
            $this->sendNotification($logbook, $unit_id);

            // 6. Response Sukses
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Logbook berhasil ditambahkan',
                    'data' => $logbook
                ], 201);
            }

            return redirect()->route('logbook.index', $unit_id)->with('successMessage', 'Logbook berhasil ditambahkan!');

        } catch (\Exception $e) {
            Log::error('Error creating logbook:', ['error' => $e->getMessage()]);
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membuat logbook: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->withInput()->with('errorMessage', 'Gagal membuat logbook: ' . $e->getMessage());
        }
    }

    public function approve($unit_id, $logbook_id)
    {
        try {
            $logbook = Logbook::find($logbook_id);

            if (!$logbook) {
                if (request()->wantsJson()) return response()->json(['success' => false, 'message' => 'Logbook tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Logbook tidak ditemukan');
            }

            if (auth()->user()->access_level >= 1) {
                $logbook->update([
                    'is_approved' => 1, 
                    'approved_by' => auth()->user()->id,
                    'signed_by' => auth()->user()->id,
                    'signed_at' => now(),
                ]);

                if (request()->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Logbook berhasil disetujui',
                        'data' => $logbook
                    ]);
                }

                return redirect()->route('logbook.index', $unit_id)->with('successMessage', 'Status logbook: Disetujui');
            } else {
                if (request()->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses'], 403);
                }
                return redirect()->route('logbook.index', $unit_id)->with('errorMessage', 'Anda tidak memiliki hak akses');
            }
        } catch (\Exception $e) {
            if (request()->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            return back()->with('errorMessage', 'Terjadi kesalahan saat approve.');
        }
    }

    public function destroy($unit_id, $logbook_id)
    {
        try {
            $logbook = Logbook::find($logbook_id);

            if (!$logbook) {
                if (request()->wantsJson()) return response()->json(['success' => false, 'message' => 'Logbook tidak ditemukan'], 404);
                return back()->with('errorMessage', 'Logbook tidak ditemukan');
            }

            // Hapus items & related data (Cascade delete usually handles this, but good to be safe)
            $logbook->delete();

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Logbook berhasil dihapus']);
            }

            return response()->json(['success' => true, 'message' => 'Logbook berhasil dihapus']);

        } catch (\Exception $e) {
            if (request()->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            return back()->with('errorMessage', 'Gagal menghapus logbook.');
        }
    }

    // --- HELPER METHODS ---

    private function sendNotification($logbook, $unit_id)
    {
        try {
            $notification = Notification::create([
                'author_id' => auth()->id(),
                'title' => 'New Logbook Added',
                'body' => auth()->user()->name . ' added a new logbook: ' . $logbook->judul,
                'profile' => auth()->user()->profile_picture ?? 'default.png',
                'link' => route('logbook.index', $unit_id)
            ]);

            // Kirim ke semua user
            $users = User::all();
            $pivotData = [];
            foreach ($users as $user) {
                $pivotData[] = [
                    'user_id' => $user->id,
                    'notification_id' => $notification->id,
                    'status' => 0,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            DB::table('user_notifications')->insert($pivotData);

        } catch (\Exception $e) {
            Log::error('Notif Error: ' . $e->getMessage()); // Silent error for notif
        }
    }

    // --- VIEW METHODS (Tetap sama, tambahkan try-catch simple) ---

    public function create($unit_id) {
        $unit = Unit::find($unit_id);
        if(!$unit) abort(404);
        return view('logbook.create', compact('unit'));
    }

    public function edit($unit_id, $logbook_id) {
        $unit = Unit::find($unit_id);
        $logbook = Logbook::find($logbook_id);
        if(!$unit || !$logbook) abort(404);
        return view('logbook.edit', compact('unit', 'logbook'));
    }

    public function update(Request $request, $unit_id, $logbook_id) {
        // Logic update header logbook sama seperti store, bungkus try-catch
        try {
             $logbook = Logbook::find($logbook_id);
             if(!$logbook) return back()->with('errorMessage', 'Logbook not found');
             
             $logbook->update([
                 'judul' => $request->nameWithTitle,
                 'date' => $request->dateWithTitle,
                 'shift' => $request->radio_shift
             ]);
             
             return redirect()->route('logbook.index', $unit_id)->with('successMessage', 'Logbook updated');
        } catch(\Exception $e) {
             return back()->with('errorMessage', 'Update failed');
        }
    }
    
    public function show($unit_id, $logbook_id) {
        $logbook = Logbook::with(['items.teknisi_user'])->find($logbook_id);
        if(!$logbook) abort(404);
        $logbookItems = $logbook->items;
        return view('logbook.view', compact('logbook', 'logbookItems', 'unit_id'));
    }
    
    public function editContent($unit_id, $logbook_id) {
        $unit = Unit::find($unit_id);
        $logbook = Logbook::find($logbook_id);
        if(!$unit || !$logbook) abort(404);
        
        $logbookItems = LogbookItem::with('teknisi_user')
                                  ->where('logbook_id', $logbook_id)
                                  ->orderBy('created_at', 'asc')
                                  ->get();
        return view('logbook.edit-content', compact('unit', 'logbook', 'logbookItems', 'unit_id'));
    }

    public function statistics(Request $request) {
        try {
            $totalLogbooks = Logbook::count();
			$approvedLogbooks = Logbook::where('is_approved', 1)->count();
			$pendingLogbooks = Logbook::where('is_approved', 0)->count();

			$unitsData = Unit::withCount('logbooks')->get();

			$perUnitStats = $unitsData->map(function($unit) {
				return [
					'unit_id' => $unit->id,
					'unit_name' => $unit->nama, 
					'total_logbooks' => $unit->logbooks_count,
				];
			});

			return response()->json([
				'success' => true,
				'data' => [
					'global_summary' => [
						'total_all' => $totalLogbooks,
						'total_approved' => $approvedLogbooks,
						'total_pending' => $pendingLogbooks
					],
					'breakdown_per_unit' => $perUnitStats
				]
			]);
        } catch(\Exception $e) {
             return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}