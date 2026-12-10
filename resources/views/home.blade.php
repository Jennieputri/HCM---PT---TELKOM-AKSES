@extends("layouts")

@section("title", "Beranda")

@section("content")
	<div id="dashboard-page" class="dashboard" data-summary-url="{{ route("ajax.dashboard.summary") }}">
		<section class="dashboard-hero reveal" aria-labelledby="dashboard-greeting">
			<div class="dashboard-hero-text">
				<p class="dashboard-eyebrow" id="dashboard-today"></p>
				<h2 class="dashboard-greeting" id="dashboard-greeting">
					<span id="dashboard-salutation">Selamat datang</span>
					, {{ $employee->name }}
				</h2>
				<p class="dashboard-subtitle">NIK {{ $employee->nik }} · Ini ringkasan hari ini.</p>
			</div>

			<div class="dashboard-hero-actions">
				@if ($isHcm)
					<a href="{{ route("administrator.approval") }}" class="btn btn-hero">
						<i class="bi bi-person-check" aria-hidden="true"></i>
						Cek Pendaftar
					</a>
				@endif

				<a href="{{ route("operasional.sto") }}" class="btn btn-hero is-ghost">
					<i class="bi bi-geo-alt" aria-hidden="true"></i>
					Buka Peta STO
				</a>
			</div>
		</section>

		@php($statTileColumn = $isHcm ? "col-12 col-sm-6 col-xl-3" : "col-12 col-md-4")

		<section class="row g-3 mb-3" aria-label="Ringkasan angka">
			@if ($isHcm)
				<div class="{{ $statTileColumn }}">
					<article class="stat-tile tone-teal reveal">
						<span class="stat-tile-icon" aria-hidden="true"><i class="bi bi-people-fill"></i></span>
						<p class="stat-tile-label">Karyawan Aktif</p>
						<p class="stat-tile-value" data-count-up="employees.active">0</p>
						<p class="stat-tile-caption">
							dari
							<span data-count-up="employees.total">0</span>
							akun terdaftar
						</p>
					</article>
				</div>
			@endif

			<div class="{{ $statTileColumn }}">
				<article class="stat-tile tone-violet reveal">
					<span class="stat-tile-icon" aria-hidden="true"><i class="bi bi-tools"></i></span>
					<p class="stat-tile-label">Alat Kerja Dipinjam</p>
					<p class="stat-tile-value" data-count-up="alat_kerja.borrowed">0</p>
					<p class="stat-tile-caption">
						dari
						<span data-count-up="alat_kerja.total">0</span>
						alat tercatat
					</p>
				</article>
			</div>

			<div class="{{ $statTileColumn }}">
				<article class="stat-tile tone-sky reveal">
					<span class="stat-tile-icon" aria-hidden="true"><i class="bi bi-broadcast-pin"></i></span>
					<p class="stat-tile-label">STO Aktif</p>
					<p class="stat-tile-value" data-count-up="sto.active">0</p>
					<p class="stat-tile-caption">
						dari
						<span data-count-up="sto.total">0</span>
						STO tercatat
					</p>
				</article>
			</div>

			<div class="{{ $statTileColumn }}">
				@if ($isHcm)
					<a href="{{ route("administrator.approval") }}" class="stat-tile tone-amber is-link reveal">
						<span class="stat-tile-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
						<p class="stat-tile-label">Pendaftar Baru</p>
						<p class="stat-tile-value" data-count-up="administration.pending_approvals">0</p>
						<p class="stat-tile-caption">menunggu disetujui</p>
					</a>
				@else
					<article class="stat-tile tone-berry reveal">
						<span class="stat-tile-icon" aria-hidden="true"><i class="bi bi-pin-map"></i></span>
						<p class="stat-tile-label">Kecamatan</p>
						<p class="stat-tile-value" data-count-up="sto.kecamatan">0</p>
						<p class="stat-tile-caption">yang punya STO</p>
					</article>
				@endif
			</div>
		</section>

		<section class="card dashboard-panel reveal mb-3" aria-labelledby="absen-status-title">
			<div class="card-body">
				<header class="dashboard-panel-header">
					<div>
						<h3 class="dashboard-panel-title" id="absen-status-title">
							{{ $isHcm ? "Pengajuan Absen Karyawan" : "Pengajuan Absen Saya" }}
						</h3>
						<p class="dashboard-panel-subtitle">Cuti, sakit, dan perjalanan dinas (SPPD).</p>
					</div>
					<a href="{{ route("operasional.absen", $isHcm ? ["status" => "Menunggu"] : []) }}" class="dashboard-panel-link">
						{{ $isHcm ? "Proses pengajuan" : "Lihat pengajuan" }}
						<i class="bi bi-arrow-right" aria-hidden="true"></i>
					</a>
				</header>

				<div class="absen-overview {{ $isHcm ? "" : "has-leave-balance" }}">
					<div>
						<div class="stacked-bar" id="absen-status-bar" role="img" aria-label="Status pengajuan absen"></div>
						<ul class="status-legend is-three-columns" id="absen-status-legend"></ul>
					</div>

					@unless ($isHcm)
						<div id="leave-balance-meter"></div>
					@endunless
				</div>
			</div>
		</section>

		<div class="row g-3">
			@if ($isHcm)
				<div class="col-12 col-lg-7">
					<section class="card dashboard-panel reveal h-100" aria-labelledby="employee-status-title">
						<div class="card-body">
							<header class="dashboard-panel-header">
								<div>
									<h3 class="dashboard-panel-title" id="employee-status-title">Status Akun Karyawan</h3>
									<p class="dashboard-panel-subtitle">Akun yang aktif, menunggu, ditolak, dan nonaktif.</p>
								</div>
								<p class="dashboard-panel-total">
									<span data-count-up="employees.total">0</span>
									akun
								</p>
							</header>

							<div class="stacked-bar" id="employee-status-bar" role="img" aria-label="Status akun karyawan"></div>
							<ul class="status-legend" id="employee-status-legend"></ul>
						</div>
					</section>
				</div>
			@endif

			<div class="col-12 col-lg-5">
				<section class="card dashboard-panel reveal h-100" aria-labelledby="alat-kerja-title">
					<div class="card-body">
						<header class="dashboard-panel-header">
							<div>
								<h3 class="dashboard-panel-title" id="alat-kerja-title">Kondisi Alat Kerja</h3>
								<p class="dashboard-panel-subtitle">Alat yang masih baik dan yang sudah dikembalikan.</p>
							</div>
						</header>

						<div class="meter-list" id="alat-kerja-meters"></div>
					</div>
				</section>
			</div>

			<div class="col-12 col-lg-7">
				<section class="card dashboard-panel reveal h-100" aria-labelledby="sto-kecamatan-title">
					<div class="card-body">
						<header class="dashboard-panel-header">
							<div>
								<h3 class="dashboard-panel-title" id="sto-kecamatan-title">STO per Kecamatan</h3>
								<p class="dashboard-panel-subtitle">Jumlah STO di tiap kecamatan.</p>
							</div>
							<a href="{{ route("operasional.sto") }}" class="dashboard-panel-link">
								Lihat peta
								<i class="bi bi-arrow-right" aria-hidden="true"></i>
							</a>
						</header>

						<ul class="bar-list" id="sto-kecamatan-bars" aria-label="Jumlah STO per kecamatan"></ul>
					</div>
				</section>
			</div>

			@if ($isHcm)
				<div class="col-12 col-lg-5">
					<section class="card dashboard-panel reveal h-100" aria-labelledby="master-data-title">
						<div class="card-body">
							<header class="dashboard-panel-header">
								<div>
									<h3 class="dashboard-panel-title" id="master-data-title">Data Utama</h3>
									<p class="dashboard-panel-subtitle">Klik untuk melihat atau mengubah.</p>
								</div>
							</header>

							<div class="master-data-list">
								<a href="{{ route("administrator.employee") }}" class="master-data-item tone-teal">
									<span class="master-data-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
									<span class="master-data-label">Karyawan</span>
									<span class="master-data-value" data-count-up="employees.total">0</span>
								</a>
								<a href="{{ route("administrator.role") }}" class="master-data-item tone-violet">
									<span class="master-data-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
									<span class="master-data-label">Hak Akses</span>
									<span class="master-data-value" data-count-up="administration.roles">0</span>
								</a>
								<a href="{{ route("administrator.position") }}" class="master-data-item tone-berry">
									<span class="master-data-icon" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
									<span class="master-data-label">Jabatan</span>
									<span class="master-data-value" data-count-up="administration.positions">0</span>
								</a>
							</div>
						</div>
					</section>
				</div>
			@endif
		</div>
	</div>
@endsection

@push("scripts")
	<script src="@versionedAsset("assets/js/pages/home-dashboard.js")"></script>
@endpush
