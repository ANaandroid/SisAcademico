<div class="d-flex gap-2">
    <a href="{{ request()->fullUrlWithQuery(['formato' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['formato' => 'csv']) }}" class="btn btn-outline-success"><i class="bi bi-filetype-csv"></i> Excel (CSV)</a>
</div>
