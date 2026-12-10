@if ($errors->any() || session("success"))
	<div
		id="flash-alert"
		hidden
		data-type="{{ $errors->any() ? "error" : "success" }}"
		data-title="{{ $errors->any() ? "Periksa kembali" : "Berhasil" }}"
		data-messages="{{ json_encode($errors->any() ? $errors->all() : [session("success")]) }}"
	></div>

	<link rel="stylesheet" href="@versionedAsset("assets/css/hcm-alert.css")" />
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
	<script src="@versionedAsset("assets/js/hcm-alert.js")"></script>
	<script src="@versionedAsset("assets/js/flash-alert.js")"></script>
@endif
