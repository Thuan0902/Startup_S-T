<?php

namespace App\Http\Controllers;

use App\Services\DocumentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentImportController extends Controller
{
    public function index()
    {
        return view('Admin.import');
    }

    public function preview(Request $request, DocumentImportService $importer)
    {
        $validated = $request->validate([
            'entity' => ['required', 'in:categories,occasions,products,articles'],
            'file' => ['required', 'file', 'mimes:json,csv,xlsx', 'max:10240'],
        ]);

        $rows = $importer->parse($request->file('file'), $validated['entity']);
        $preview = $importer->preview($validated['entity'], $rows);

        $request->session()->put('document_import', [
            'entity' => $validated['entity'],
            'rows' => $rows,
        ]);

        return view('Admin.import-preview', [
            'entity' => $validated['entity'],
            'preview' => $preview,
        ]);
    }

    public function commit(Request $request, DocumentImportService $importer)
    {
        $validated = $request->validate([
            'duplicate_action' => ['required', 'in:skip,update'],
        ]);
        $import = $request->session()->get('document_import');

        if (! is_array($import) || empty($import['rows'])) {
            return redirect()->route('admin.import')->with('error', 'Phiên preview đã hết hạn. Vui lòng tải lại tài liệu.');
        }

        $result = $importer->commit($import['entity'], $import['rows'], $validated['duplicate_action'], Auth::id());
        $request->session()->forget('document_import');

        return redirect()->route('admin.import')->with(
            'success',
            "Đã nhập xong: {$result['created']} tạo mới, {$result['updated']} cập nhật, {$result['skipped']} bỏ qua."
        );
    }
}
