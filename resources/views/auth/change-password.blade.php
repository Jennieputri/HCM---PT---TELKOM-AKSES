@php
 $passwordFields = [
 	["name" => "current_password", "label" => "Password Saat Ini", "icon" => "bi-lock", "autocomplete" => "current-password", "hint" => null],
 	["name" => "password", "label" => "Password Baru", "icon" => "bi-key", "autocomplete" => "new-password", "hint" => "Minimal 8 karakter, campur huruf dan angka. Jangan pakai NIK."],
 	["name" => "password_confirmation", "label" => "Ulangi Password Baru", "icon" => "bi-key-fill", "autocomplete" => "new-password", "hint" => null],
 ];
 $focusedField = $errors->keys()[0] ?? "current_password";
@endphp

<!DOCTYPE html>
<html lang="id">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />

		<title>Ganti Password | HCM PT. Telkom Akses Branch Palangkaraya</title>

		<link rel="icon" type="image/png" sizes="32x32" href="{{ asset("favicon-32x32.png") }}" />
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.0/index.css" />
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" />
		<link rel="stylesheet" href="@versionedAsset("assets/css/login.css")" />
	</head>

	<body>
		<div class="login-page">
			<div class="login-container">
				<div class="login-info">
					<div class="info-content">
						<span class="hcm-text">HCM</span>

						<h1>
							PT. Telkom Akses
							<br />
							Branch Palangkaraya
						</h1>

						<div class="red-line"></div>

						<p>Password yang hanya Anda tahu menjaga data Anda tetap aman.</p>
					</div>
				</div>

				<main class="login-card">
					<img src="{{ asset("assets/images/logo-telkomakses.png") }}" class="card-logo" alt="Logo Telkom Akses" />

					<h2>Ganti Password</h2>

					<p class="login-description">
						@if ($isRequired)
							Halo, {{ Auth::user()->name }}. Ganti password awal Anda dulu, baru bisa lanjut.
						@else
								Setelah diganti, akun Anda otomatis keluar dari perangkat lain.
						@endif
					</p>

					<form action="{{ route("password.update") }}" method="POST">
						@csrf

						<input type="text" name="username" value="{{ Auth::user()->nik }}" autocomplete="username" hidden readonly />

						@foreach ($passwordFields as $field)
							<div class="form-group">
								<label for="{{ $field["name"] }}">{{ $field["label"] }}</label>

								<div @class(["input-group-custom", "input-error" => $errors->has($field["name"])])>
									<i class="bi {{ $field["icon"] }}" aria-hidden="true"></i>

									<input
										type="password"
										id="{{ $field["name"] }}"
										name="{{ $field["name"] }}"
										autocomplete="{{ $field["autocomplete"] }}"
										aria-describedby="{{ $field["name"] }}_help"
										@if ($errors->has($field["name"])) aria-invalid="true" @endif
										@if ($field["name"] === $focusedField) autofocus @endif
										required
									/>

									<button type="button" class="password-button" aria-label="Tampilkan password">
										<i class="bi bi-eye" aria-hidden="true"></i>
									</button>
								</div>

								<p id="{{ $field["name"] }}_help" class="{{ $errors->has($field["name"]) ? "field-error" : "field-hint" }}">
									{{ $errors->first($field["name"]) ?: $field["hint"] }}
								</p>
							</div>
						@endforeach

						<button type="submit" class="btn-login">
							Simpan Password
							<i class="bi bi-arrow-right" aria-hidden="true"></i>
						</button>
					</form>

					@if ($isRequired)
						<form action="{{ route("logout") }}" method="POST" class="password-exit">
							@csrf

							<button type="submit" class="btn-register">
								<i class="bi bi-box-arrow-right" aria-hidden="true"></i>
								Keluar
							</button>
						</form>
					@else
						<a href="{{ route("home") }}" class="btn-register password-exit">
							<i class="bi bi-arrow-left" aria-hidden="true"></i>
							Kembali ke Beranda
						</a>
					@endif
				</main>
			</div>
		</div>

		<script src="@versionedAsset("assets/js/pages/auth-password-toggle.js")"></script>
	</body>
</html>
