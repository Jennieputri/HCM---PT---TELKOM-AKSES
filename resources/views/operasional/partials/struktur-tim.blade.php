<div @class(["struktur-tim", "is-lebar" => $team["lebar"] ?? false])>
	<h4 class="struktur-tim-nama">
		{{ $team["nama"] }}
		<span class="struktur-tim-jumlah">{{ $team["anggota"]->count() }}</span>
		<button
			type="button"
			class="struktur-tim-toggle d-md-none collapsed"
			data-bs-toggle="collapse"
			data-bs-target="#{{ $teamId }}"
			aria-expanded="false"
			aria-controls="{{ $teamId }}"
			aria-label="Tampilkan anggota {{ $team["nama"] }}"
		>
			<i class="bi bi-chevron-down" aria-hidden="true"></i>
		</button>
	</h4>

	<div class="collapse struktur-tim-panel" id="{{ $teamId }}">
		<div class="struktur-anggota">
			@forelse ($team["anggota"] as $member)
				@include("operasional.partials.struktur-kartu", ["member" => $member])
			@empty
				<p class="struktur-kosong">Belum ada anggota {{ $team["nama"] }}.</p>
			@endforelse
		</div>
	</div>

	@if ($team["bawahan"])
		<div class="struktur-bawahan" role="group" aria-label="Di bawah {{ $team["nama"] }}">
			@include("operasional.partials.struktur-tim", ["team" => $team["bawahan"], "teamId" => $teamId . "-bawahan"])
		</div>
	@endif
</div>
