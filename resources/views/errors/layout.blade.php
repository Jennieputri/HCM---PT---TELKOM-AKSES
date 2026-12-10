<!DOCTYPE html>
<html lang="id">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />

		<title>@yield("title") | HCM PT. Telkom Akses Branch Palangkaraya</title>

		<script src="@versionedAsset("assets/js/color-mode.js")"></script>

		<link rel="icon" type="image/png" sizes="32x32" href="{{ asset("favicon-32x32.png") }}" />
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.0/index.css" />
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
		<link rel="stylesheet" href="@versionedAsset("assets/css/adminlte.min.css")" />
		<link rel="stylesheet" href="@versionedAsset("assets/css/hcm.css")" />
		<link rel="stylesheet" href="@versionedAsset("assets/css/pages/error.css")" />
	</head>

	<body>
		<main class="error-page">
			<div class="error-content">
				<p class="error-code" aria-hidden="true">@yield("code")</p>
				<h1 class="error-title">@yield("title")</h1>
				<p class="error-message">@yield("message")</p>

				<a href="{{ url("/") }}" class="btn btn-primary">
					<i class="bi bi-house-door me-1" aria-hidden="true"></i>
					Kembali ke Beranda
				</a>
			</div>
		</main>
	</body>
</html>
