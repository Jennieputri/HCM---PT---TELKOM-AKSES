@extends("layouts")

@section("title", "Absen")

@section("content")
	<div
		id="absen-page"
		data-is-hcm="{{ auth()->user()->isHcm() ? "1" : "0" }}"
		data-list-url="{{ route("ajax.operasional.absen.list") }}"
		data-nomor-dokumen-url="{{ route("ajax.operasional.absen.nomor-dokumen") }}"
		data-save-url="{{ route("ajax.operasional.absen.save") }}"
		data-delete-url="{{ route("ajax.operasional.absen.delete") }}"
		data-approve-url="{{ route("ajax.operasional.absen.approve") }}"
		data-download-url="{{ route("operasional.absen.download", ["id" => "ABSEN_ID"]) }}"
		data-surat-dokter-url="{{ route("operasional.absen.surat-dokter", ["id" => "ABSEN_ID"]) }}"
		data-reject-url="{{ route("ajax.operasional.absen.reject") }}"
	>
		<div class="card table-card mb-4">
			<div class="card-header">
				<div class="table-card-header">
					<div>
						<h3 class="card-title">Daftar Absen</h3>
						<p class="table-card-subtitle">Pengajuan cuti, sakit, dan perjalanan dinas (SPPD).</p>
					</div>

					<div class="table-card-actions">
						<button
							type="button"
							class="btn btn-filter-toggle"
							data-bs-toggle="collapse"
							data-bs-target="#absen-filter-panel"
							aria-expanded="false"
							aria-controls="absen-filter-panel"
						>
							<i class="bi bi-funnel me-1" aria-hidden="true"></i>
							Filter
							<span class="filter-count d-none" data-filter-count="absen-filter-panel">0</span>
						</button>

						@unless (auth()->user()->isHcm())
							<button type="button" id="btn-add-absen" class="btn btn-primary">
								<i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
								Ajukan Absen
							</button>
						@endunless
					</div>
				</div>
			</div>

			<div class="collapse" id="absen-filter-panel">
				<div class="filter-panel">
					<div class="filter-row">
						<div class="filter-field">
							<label for="absen-filter-karyawan" class="form-label">Karyawan</label>
							<input
								type="search"
								class="form-control"
								id="absen-filter-karyawan"
								name="karyawan"
								placeholder="Nama atau NIK"
								data-filter
							/>
						</div>

						<div class="filter-field">
							<label for="absen-filter-jenis" class="form-label">Jenis</label>
							<select class="form-select" id="absen-filter-jenis" name="jenis" data-filter>
								<option value="">Semua</option>
								<option value="SPPD">SPPD</option>
								<option value="Sakit">Sakit</option>
								<option value="Cuti">Cuti</option>
							</select>
						</div>

						<div class="filter-field">
							<label for="absen-filter-tanggal_mulai" class="form-label">Tanggal Mulai</label>
							<input type="date" class="form-control" id="absen-filter-tanggal_mulai" name="tanggal_mulai" data-filter />
						</div>

						<div class="filter-field">
							<label for="absen-filter-tanggal_selesai" class="form-label">Tanggal Selesai</label>
							<input type="date" class="form-control" id="absen-filter-tanggal_selesai" name="tanggal_selesai" data-filter />
						</div>

						<div class="filter-field">
							<label for="absen-filter-nomor_dokumen" class="form-label">Nomor Dokumen</label>
							<input
								type="search"
								class="form-control"
								id="absen-filter-nomor_dokumen"
								name="nomor_dokumen"
								placeholder="Nomor dokumen"
								data-filter
							/>
						</div>

						<div class="filter-field">
							<label for="absen-filter-status" class="form-label">Status</label>
							<select class="form-select" id="absen-filter-status" name="status" data-filter>
								<option value="">Semua</option>
								<option value="Menunggu">Menunggu</option>
								<option value="Disetujui">Disetujui</option>
								<option value="Ditolak">Ditolak</option>
							</select>
						</div>

						<div class="filter-actions">
							<button type="button" class="btn btn-filter-reset" data-filter-reset>
								<i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>
								Hapus Filter
							</button>
						</div>
					</div>
				</div>
			</div>

			<div class="card-body">
				<div class="table-responsive">
					<table id="absen-table" class="table data-table align-middle w-100">
						<thead>
							<tr>
								<th>No.</th>
								<th>Karyawan</th>
								<th>Jenis</th>
								<th>Tanggal Mulai</th>
								<th>Tanggal Selesai</th>
								<th>Nomor Dokumen</th>
								<th>Status</th>
								<th class="text-end">Aksi</th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
		</div>
	</div>

	<div class="modal fade" id="absen-form-modal" tabindex="-1" aria-labelledby="absen-form-title" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
			<div class="modal-content">
				<form id="absen-form" enctype="multipart/form-data" novalidate>
					<div class="modal-header">
						<h5 class="modal-title fw-bold" id="absen-form-title">Ajukan Absen</h5>

						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
					</div>

					<div class="modal-body">
						<div class="form-field mb-4">
							<label for="absen-nomor-dokumen" class="form-label fw-semibold">Nomor Dokumen</label>
							<input
								type="text"
								class="form-control"
								id="absen-nomor-dokumen"
								name="nomor_dokumen"
								placeholder="Terisi otomatis"
								readonly
							/>
							<small class="text-muted">Nomor ini dibuat otomatis.</small>
						</div>

						<div id="cuti-jenis-wrapper" class="form-field mb-4 d-none">
							<label for="cuti-jenis" class="form-label fw-semibold">Jenis Cuti</label>
							<select class="form-select" id="cuti-jenis" name="jenis_cuti" required>
								<option value="">Pilih jenis cuti</option>
								<option value="Tahunan">Tahunan</option>
								<option value="Besar">Besar</option>
								<option value="CAP">CAP (Alasan Penting)</option>
								<option value="Sakit">Sakit</option>
								<option value="Bersalin">Bersalin</option>
								<option value="Haid">Haid</option>
							</select>
							<div class="invalid-feedback">Pilih jenis cuti.</div>
						</div>

						<div id="absen-step-pilih">
							<div class="form-field">
								<label for="absen-jenis" class="form-label fw-semibold">Jenis Absen</label>

								<select class="form-select" id="absen-jenis" name="jenis" required>
									<option value="">Pilih jenis absen</option>
									<option value="Cuti">Cuti</option>
									<option value="SPPD">SPPD (Perjalanan Dinas)</option>
									<option value="Sakit">Sakit</option>
								</select>

								<div class="invalid-feedback">Pilih jenis absen dulu.</div>
							</div>

							<div class="alert alert-light border mt-3 mb-0">
								<i class="bi bi-info-circle me-2"></i>
								Pilih jenis absen, lalu tekan
								<strong>Lanjut</strong>
								untuk mengisi formulir.
							</div>
						</div>

						<div id="absen-step-form" class="d-none">
							<section id="absen-form-cuti" class="d-none">
								<div class="row g-3">
									<div class="col-12">
										<h6 class="fw-bold border-bottom pb-2">Data Karyawan</h6>
									</div>

									<div class="col-md-6 form-field">
										<label class="form-label">NIK</label>
										<input type="text" class="form-control" value="{{ auth()->user()->nik }}" readonly />
									</div>

									<div class="col-md-6 form-field">
										<label class="form-label">Nama Karyawan</label>
										<input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly />
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-band" class="form-label">Band</label>
										<input
											type="text"
											class="form-control"
											id="cuti-band"
											name="band"
											maxlength="100"
											placeholder="Isi band Anda"
										/>
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-jabatan" class="form-label">Jabatan</label>
										<input
											type="text"
											class="form-control"
											id="cuti-jabatan"
											name="jabatan"
											maxlength="150"
											placeholder="Isi jabatan Anda"
										/>
									</div>

									<div class="col-12 form-field">
										<label for="cuti-unit-kerja" class="form-label">Unit Kerja</label>
										<input
											type="text"
											class="form-control"
											id="cuti-unit-kerja"
											name="unit_kerja"
											maxlength="150"
											placeholder="Isi unit kerja Anda"
										/>
									</div>

									<div class="col-12">
										<h6 class="fw-bold border-bottom pb-2">Data Cuti</h6>
									</div>

									<div class="col-md-4 form-field">
										<label for="cuti-lama" class="form-label">Lama Cuti (Hari)</label>
										<input
											type="number"
											class="form-control"
											id="cuti-lama"
											name="lama_cuti"
											min="1"
											placeholder="Terisi otomatis"
											readonly
											required
										/>
										<small class="leave-balance-hint" id="cuti-sisa" role="status">Dihitung otomatis dari tanggal cuti.</small>
									</div>

									<div class="col-md-4 form-field">
										<label for="cuti-mulai" class="form-label">Tanggal Mulai</label>
										<input type="date" class="form-control" id="cuti-mulai" name="cuti_tanggal_mulai" required />
										<div class="invalid-feedback">Pilih tanggal mulai cuti.</div>
									</div>

									<div class="col-md-4 form-field">
										<label for="cuti-selesai" class="form-label">Tanggal Selesai</label>
										<input type="date" class="form-control" id="cuti-selesai" name="cuti_tanggal_selesai" required />
										<div class="invalid-feedback">Pilih tanggal selesai cuti.</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-alamat" class="form-label">Alamat Selama Cuti</label>
										<textarea class="form-control" id="cuti-alamat" name="alamat_selama_cuti" rows="2" required></textarea>
										<div class="invalid-feedback">Isi alamat selama cuti.</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-telepon" class="form-label">Nomor HP Selama Cuti</label>
										<input type="tel" class="form-control" id="cuti-telepon" name="telepon_cuti" maxlength="20" required />
										<div class="invalid-feedback">Isi nomor HP yang bisa dihubungi.</div>
									</div>

									<div class="col-12">
										<h6 class="fw-bold border-bottom pb-2">Perjalanan Berangkat</h6>
										<small class="text-muted">Isi kalau Anda bepergian. Boleh dikosongkan.</small>
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-berangkat-mulai" class="form-label">Tanggal Mulai</label>
										<input type="date" class="form-control" id="cuti-berangkat-mulai" name="perjalanan_berangkat_mulai" />
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-berangkat-selesai" class="form-label">Tanggal Selesai</label>
										<input type="date" class="form-control" id="cuti-berangkat-selesai" name="perjalanan_berangkat_selesai" />
									</div>

									<div class="col-12">
										<h6 class="fw-bold border-bottom pb-2">Perjalanan Pulang</h6>
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-pulang-mulai" class="form-label">Tanggal Mulai</label>
										<input type="date" class="form-control" id="cuti-pulang-mulai" name="perjalanan_pulang_mulai" />
									</div>

									<div class="col-md-6 form-field">
										<label for="cuti-pulang-selesai" class="form-label">Tanggal Selesai</label>
										<input type="date" class="form-control" id="cuti-pulang-selesai" name="perjalanan_pulang_selesai" />
									</div>

									<div class="col-12 form-field">
										<label for="cuti-alasan" class="form-label">Alasan Cuti</label>
										<textarea
											class="form-control"
											id="cuti-alasan"
											name="alasan_cuti"
											rows="3"
											maxlength="1000"
											required
										></textarea>
										<div class="invalid-feedback">Isi alasan cuti.</div>
									</div>
								</div>
							</section>

							<section id="absen-form-sppd" class="d-none">
								<div class="row g-3">
									<div class="col-md-6 form-field">
										<label for="sppd-tanggal-surat" class="form-label">Tanggal Surat</label>
										<input type="date" class="form-control" id="sppd-tanggal-surat" name="tanggal_surat" required />
										<div class="invalid-feedback">Pilih tanggal surat.</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="sppd-perihal" class="form-label">Tugas yang Dikerjakan</label>
										<input type="text" class="form-control" id="sppd-perihal" name="perihal_pekerjaan" maxlength="255" required />
										<div class="invalid-feedback">Isi tugas yang dikerjakan.</div>
									</div>

									<div class="col-12 form-field">
										<label for="sppd-lokasi" class="form-label">Lokasi Tugas</label>
										<input type="text" class="form-control" id="sppd-lokasi" name="lokasi_pekerjaan" maxlength="255" required />
										<div class="invalid-feedback">Isi lokasi tugas.</div>
									</div>

									<div class="col-12">
										<h6 class="fw-bold border-bottom pb-2">Karyawan yang Bertugas</h6>
										<small class="text-muted">Isi 1 sampai 3 karyawan.</small>
									</div>

									<div class="col-12">
										<div class="table-responsive">
											<table class="table table-bordered align-middle">
												<thead class="table-light">
													<tr>
														<th>No.</th>
														<th>NIK</th>
														<th>Nama</th>
														<th>Jabatan</th>
														<th>Kota Asal</th>
														<th>Kota Tujuan</th>
													</tr>
												</thead>
												<tbody>
													@for ($i = 0; $i < 3; $i++)
														<tr>
															<td>{{ $i + 1 }}</td>
															<td>
																<input
																	type="text"
																	class="form-control"
																	name="sppd_karyawan[{{ $i }}][nik]"
																	aria-label="NIK karyawan {{ $i + 1 }}"
																	maxlength="30"
																/>
															</td>
															<td>
																<input
																	type="text"
																	class="form-control"
																	name="sppd_karyawan[{{ $i }}][nama]"
																	aria-label="Nama karyawan {{ $i + 1 }}"
																	maxlength="150"
																/>
															</td>
															<td>
																<input
																	type="text"
																	class="form-control"
																	name="sppd_karyawan[{{ $i }}][position]"
																	aria-label="Jabatan karyawan {{ $i + 1 }}"
																	maxlength="150"
																/>
															</td>
															<td>
																<input
																	type="text"
																	class="form-control"
																	name="sppd_karyawan[{{ $i }}][kota_asal]"
																	aria-label="Kota asal karyawan {{ $i + 1 }}"
																	maxlength="150"
																/>
															</td>
															<td>
																<input
																	type="text"
																	class="form-control"
																	name="sppd_karyawan[{{ $i }}][kota_tujuan]"
																	aria-label="Kota tujuan karyawan {{ $i + 1 }}"
																	maxlength="150"
																/>
															</td>
														</tr>
													@endfor
												</tbody>
											</table>
										</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="sppd-mulai" class="form-label">Tanggal Mulai Tugas</label>
										<input type="date" class="form-control" id="sppd-mulai" name="sppd_tanggal_mulai" required />
										<div class="invalid-feedback">Pilih tanggal mulai tugas.</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="sppd-selesai" class="form-label">Tanggal Selesai Tugas</label>
										<input type="date" class="form-control" id="sppd-selesai" name="sppd_tanggal_selesai" required />
										<div class="invalid-feedback">Pilih tanggal selesai tugas.</div>
									</div>
								</div>
							</section>

							<section id="absen-form-sakit" class="d-none">
								<div class="row g-3">
									<div class="col-md-6 form-field">
										<label for="absen-tanggal-mulai" class="form-label">Tanggal Mulai</label>
										<input type="date" class="form-control" id="absen-tanggal-mulai" name="tanggal_mulai" required />
										<div class="invalid-feedback">Pilih tanggal mulai.</div>
									</div>

									<div class="col-md-6 form-field">
										<label for="absen-tanggal-selesai" class="form-label">Tanggal Selesai</label>
										<input type="date" class="form-control" id="absen-tanggal-selesai" name="tanggal_selesai" required />
										<div class="invalid-feedback">Pilih tanggal selesai.</div>
									</div>

									<div class="col-12 form-field">
										<label for="absen-keterangan" class="form-label">Keterangan Sakit</label>
										<textarea
											class="form-control"
											id="absen-keterangan"
											name="keterangan"
											rows="3"
											maxlength="1000"
											placeholder="Contoh: demam sejak kemarin"
											required
										></textarea>
										<div class="invalid-feedback">Isi keterangan sakit.</div>
									</div>

									<div class="col-12 form-field">
										<label for="absen-surat-dokter" class="form-label">
											Surat Dokter
											<span class="text-muted fw-normal">(Opsional)</span>
										</label>
										<input
											type="file"
											class="form-control"
											id="absen-surat-dokter"
											name="surat_dokter"
											accept=".pdf,.jpg,.jpeg,.png"
										/>
										<small class="text-muted">File PDF, JPG, atau PNG. Paling besar 2 MB.</small>
									</div>
								</div>
							</section>
						</div>
					</div>

					<div class="modal-footer" id="absen-footer-pilih">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

						<button type="button" class="btn btn-primary" id="btn-absen-selanjutnya">
							Lanjut
							<i class="bi bi-arrow-right ms-1"></i>
						</button>
					</div>

					<div class="modal-footer d-none" id="absen-footer-form">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

						<button type="button" class="btn btn-secondary" id="btn-absen-kembali">
							<i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
							Ganti Jenis
						</button>

						<button type="submit" class="btn btn-primary" id="btn-absen-ajukan">
							<i class="bi bi-send me-1"></i>
							Ajukan
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<div
		class="modal fade"
		id="absen-approval-modal"
		tabindex="-1"
		aria-labelledby="absen-approval-title"
		aria-hidden="true"
	>
		<div class="modal-dialog modal-lg modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="absen-approval-title">Setujui atau Tolak</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
				</div>

				<div class="modal-body">
					<dl class="record-detail-list approval-summary" id="absen-approval-summary"></dl>

					<button type="button" class="btn btn-secondary d-none mb-3" id="btn-approval-surat-dokter">
						<i class="bi bi-file-earmark-medical me-1" aria-hidden="true"></i>
						Unduh Surat Dokter
					</button>

					<div class="form-field">
						<label for="absen-approval-keterangan" class="form-label">Catatan HCM</label>

						<textarea
							class="form-control"
							id="absen-approval-keterangan"
							name="keterangan_admin"
							rows="4"
							maxlength="1000"
							placeholder="Tulis alasan setuju atau tolak"
						></textarea>
					</div>
				</div>

				<div class="modal-footer">
					<button type="button" id="btn-absen-setujui" class="btn btn-success">
						<i class="bi bi-check-lg me-1"></i>
						Setujui
					</button>

					<button type="button" id="btn-absen-tolak" class="btn btn-danger">
						<i class="bi bi-x-lg me-1"></i>
						Tolak
					</button>
				</div>
			</div>
		</div>
	</div>

	<div class="modal fade" id="absen-delete-modal" tabindex="-1" aria-labelledby="absen-delete-title" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="absen-delete-title">Hapus Absen</h5>

					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
				</div>

				<div class="modal-body">
					<p class="mb-0">
						Hapus absen
						<strong id="absen-delete-name"></strong>
						?
					</p>
					<p class="text-secondary mb-0">Data yang dihapus tidak bisa dikembalikan.</p>
				</div>

				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

					<button type="button" id="btn-confirm-delete-absen" class="btn btn-danger">Hapus</button>
				</div>
			</div>
		</div>
	</div>
@endsection

@push("scripts")
	<script src="@versionedAsset("assets/js/pages/operasional-absen.js")"></script>
@endpush
