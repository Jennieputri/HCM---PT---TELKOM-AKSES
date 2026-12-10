@extends("layouts")

@section("title", "Struktur Organisasi")

@push("styles")
	<link rel="stylesheet" href="@versionedAsset("assets/css/pages/operasional-struktur-organisasi.css")" />
@endpush

@section("content")
	<div class="card table-card">
		<div class="card-header">
			<div class="table-card-header">
				<div>
					<h3 class="card-title">Bagan Organisasi</h3>
					<p class="table-card-subtitle">{{ $totalMembers }} karyawan. Klik nama untuk melihat detailnya.</p>
				</div>

				<div class="struktur-search">
					<input
						type="search"
						id="cari-struktur"
						class="form-control"
						placeholder="Cari nama, jabatan, atau sub unit"
						aria-label="Cari struktur organisasi"
						aria-describedby="struktur-search-status"
					/>
				</div>
			</div>
		</div>

		<div class="card-body">
			<p class="struktur-search-status" id="struktur-search-status" role="status"></p>

			@if ($totalMembers === 0)
				<div class="alert alert-warning mb-0">Belum ada data struktur organisasi.</div>
			@else
				<div class="struktur-bagan" id="struktur-bagan">
					@foreach ($divisions as $divisionIndex => $division)
						<section class="struktur-divisi" aria-label="{{ $division["nama"] }}">
							<div class="struktur-pimpinan">
								@forelse ($division["pimpinan"] as $member)
									@include("operasional.partials.struktur-kartu", ["member" => $member])
								@empty
									<p class="struktur-kosong">Belum ada data {{ $division["nama"] }}.</p>
								@endforelse
							</div>

							<div class="struktur-daftar-tim">
								@foreach ($division["tim"] as $teamIndex => $team)
									@include("operasional.partials.struktur-tim", ["team" => $team, "teamId" => "struktur-tim-" . $divisionIndex . "-" . $teamIndex])
								@endforeach
							</div>
						</section>
					@endforeach
				</div>
			@endif
		</div>
	</div>
@endsection

@push("scripts")
	<script src="@versionedAsset("assets/js/pages/operasional-struktur-organisasi.js")"></script>
@endpush
