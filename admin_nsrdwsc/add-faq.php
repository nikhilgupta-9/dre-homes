<?php
include('db/config.php');
include('lock2.php');

$proj_id = intval($_GET['proj_id'] ?? ($_POST['proj_id'] ?? 0));
$error_msg = '';

$proj_name = '';
if ($proj_id > 0) {
	$pst = mysqli_prepare($conn, 'SELECT proj_name FROM tbl_proj WHERE prj_id = ? LIMIT 1');
	mysqli_stmt_bind_param($pst, 'i', $proj_id);
	mysqli_stmt_execute($pst);
	$pres = mysqli_stmt_get_result($pst);
	if ($prow = mysqli_fetch_assoc($pres)) {
		$proj_name = trim((string) ($prow['proj_name'] ?? ''));
	}
	mysqli_stmt_close($pst);
}

if (isset($_POST['add_faq'])) {
	$faq_heading = trim((string) ($_POST['faq_heading'] ?? ''));
	$faq_descp = trim((string) ($_POST['faq_descp'] ?? ''));
	$is_active = !empty($_POST['is_active']) ? '1' : '2';

	if ($proj_id <= 0) {
		$error_msg = 'Invalid project reference.';
	} elseif ($faq_heading === '' || $faq_descp === '') {
		$error_msg = 'Please enter both a heading and a description.';
	} else {
		$stmt = mysqli_prepare($conn, 'INSERT INTO tbl_proj_faq (proj_id, faq_heading, faq_descp, is_active, tstp) VALUES (?, ?, ?, ?, ?)');
		mysqli_stmt_bind_param($stmt, 'issss', $proj_id, $faq_heading, $faq_descp, $is_active, $date);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		header('Location: ' . BASE_URL . 'manage-faq.php?proj_id=' . $proj_id);
		exit;
	}
}

include('includes/header.php');
?>
	<!--begin::Body-->
	<body id="kt_body" class="header-fixed header-mobile-fixed subheader-enabled subheader-fixed aside-enabled aside-fixed aside-minimize-hoverable page-loading">
		<!--begin::Main-->
		<!--begin::Header Mobile-->
		<div id="kt_header_mobile" class="header-mobile align-items-center header-mobile-fixed">
			<!--begin::Logo-->
			<a href="index.html">
				<img alt="Logo" src="<?=BASE_URL?>assets/media/logos/logo-light.png" />
			</a>
			<!--end::Logo-->
			<!--begin::Toolbar-->
			<div class="d-flex align-items-center">
				<!--begin::Aside Mobile Toggle-->
				<button class="btn p-0 burger-icon burger-icon-left" id="kt_aside_mobile_toggle">
					<span></span>
				</button>
				<!--end::Aside Mobile Toggle-->
				<!--begin::Header Menu Mobile Toggle-->
				<button class="btn p-0 burger-icon ml-4" id="kt_header_mobile_toggle">
					<span></span>
				</button>
				<!--end::Header Menu Mobile Toggle-->
				<!--begin::Topbar Mobile Toggle-->
				<button class="btn btn-hover-text-primary p-0 ml-2" id="kt_header_mobile_topbar_toggle">
					<span class="svg-icon svg-icon-xl">
						<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
							<g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
								<polygon points="0 0 24 0 24 24 0 24" />
								<path d="M12,11 C9.790861,11 8,9.209139 8,7 C8,4.790861 9.790861,3 12,3 C14.209139,3 16,4.790861 16,7 C16,9.209139 14.209139,11 12,11 Z" fill="#000000" fill-rule="nonzero" opacity="0.3" />
								<path d="M3.00065168,20.1992055 C3.38825852,15.4265159 7.26191235,13 11.9833413,13 C16.7712164,13 20.7048837,15.2931929 20.9979143,20.2 C21.0095879,20.3954741 20.9979143,21 20.2466999,21 C16.541124,21 11.0347247,21 3.72750223,21 C3.47671215,21 2.97953825,20.45918 3.00065168,20.1992055 Z" fill="#000000" fill-rule="nonzero" />
							</g>
						</svg>
					</span>
				</button>
				<!--end::Topbar Mobile Toggle-->
			</div>
			<!--end::Toolbar-->
		</div>
		<!--end::Header Mobile-->
		<div class="d-flex flex-column flex-root">
			<!--begin::Page-->
			<div class="d-flex flex-row flex-column-fluid page">
				<!--begin::Aside-->
				<?php include('includes/sidebar.php');?>
				<!--end::Aside-->
				<!--begin::Wrapper-->
				<div class="d-flex flex-column flex-row-fluid wrapper" id="kt_wrapper">
					<!--begin::Header-->
					<div id="kt_header" class="header header-fixed">
						<!--begin::Container-->
						<div class="container-fluid d-flex align-items-stretch justify-content-between">
							<!--begin::Header Menu Wrapper-->
							<div class="header-menu-wrapper header-menu-wrapper-left" id="kt_header_menu_wrapper">
								<!--begin::Header Menu-->
								<div id="kt_header_menu" class="header-menu header-menu-mobile header-menu-layout-default">
								</div>
								<!--end::Header Menu-->
							</div>
							<!--end::Header Menu Wrapper-->
							<!--begin::Topbar-->
							<div class="topbar">
								<!--begin::User-->
								<div class="topbar-item">
									<div class="btn btn-icon btn-icon-mobile w-auto btn-clean d-flex align-items-center btn-lg px-2" id="kt_quick_user_toggle">
										<span class="text-muted font-weight-bold font-size-base d-none d-md-inline mr-1">Hi,</span>
										<span class="text-dark-50 font-weight-bolder font-size-base d-none d-md-inline mr-3"><?=htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8')?></span>
										<span class="symbol symbol-lg-35 symbol-25 symbol-light-success">
											<span class="symbol-label font-size-h5 font-weight-bold"><?=htmlspecialchars(substr((string)($_SESSION['username'] ?? ''), 0, 1), ENT_QUOTES, 'UTF-8')?></span>
										</span>
									</div>
								</div>
								<!--end::User-->
							</div>
							<!--end::Topbar-->
						</div>
						<!--end::Container-->
					</div>
					<!--end::Header-->
					<!--begin::Content-->
					<div class="content d-flex flex-column flex-column-fluid" id="kt_content">
						<!--begin::Entry-->
						<div class="d-flex flex-column-fluid">
							<!--begin::Container-->
							<div class="container">
								<!--begin::Card-->
								<div class="card card-custom gutter-b">
									<div class="card-header flex-wrap py-3">
										<div class="card-title">
											<h3 class="card-label">Add Faq<?=$proj_name !== '' ? ' — ' . htmlspecialchars($proj_name, ENT_QUOTES, 'UTF-8') : ''?></h3>
										</div>
										<div class="card-toolbar">
											<a href="<?=BASE_URL?>manage-faq.php?proj_id=<?=$proj_id?>" class="btn btn-primary font-weight-bolder">
												<span class="svg-icon svg-icon-md">
													<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
														<g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
															<rect x="0" y="0" width="24" height="24"></rect>
															<circle fill="#000000" cx="9" cy="15" r="6"></circle>
															<path d="M8.8012943,7.00241953 C9.83837775,5.20768121 11.7781543,4 14,4 C17.3137085,4 20,6.6862915 20,10 C20,12.2218457 18.7923188,14.1616223 16.9975805,15.1987057 C16.9991904,15.1326658 17,15.0664274 17,15 C17,10.581722 13.418278,7 9,7 C8.93357256,7 8.86733422,7.00080962 8.8012943,7.00241953 Z" fill="#000000" opacity="0.3"></path>
														</g>
													</svg>
												</span>Go Back
											</a>
										</div>
									</div>
									<div class="card-body">
										<?php if ($error_msg !== '') { ?>
										<div class="alert alert-danger"><?=htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8')?></div>
										<?php } ?>
										<div class="card-custom gutter-b example example-compact">
											<form action="<?=BASE_URL?>add-faq.php?proj_id=<?=$proj_id?>" method="post" id="category-frm" onsubmit="if (window.tinymce) tinymce.triggerSave();">
												<input type="hidden" name="proj_id" value="<?=$proj_id?>">
												<div class="card-body">
													<div class="form-group">
														<label for="faqHeading">Heading <span class="text-danger">*</span></label>
														<input type="text" id="faqHeading" name="faq_heading" value="<?=htmlspecialchars((string)($_POST['faq_heading'] ?? ''), ENT_QUOTES, 'UTF-8')?>" class="form-control" placeholder="Heading" autocomplete="off" required>
													</div>
													<div class="form-group">
														<label for="kt-tinymce-2">Description <span class="text-danger">*</span></label>
														<textarea name="faq_descp" class="form-control" placeholder="Description" id="kt-tinymce-2" rows="6"><?=htmlspecialchars((string)($_POST['faq_descp'] ?? ''), ENT_QUOTES, 'UTF-8')?></textarea>
													</div>
													<div class="form-group">
														<label>Status</label>
														<span class="switch switch-md switch-icon">
															<label>
																<input type="checkbox" name="is_active" value="1" <?=(!isset($_POST['add_faq']) || !empty($_POST['is_active'])) ? 'checked' : ''?>>
																<span></span>
															</label>
														</span>
													</div>
												</div>
												<div class="card-footer">
													<button type="submit" name="add_faq" class="btn btn-primary mr-2">Submit</button>
													<button type="reset" class="btn btn-secondary">Reset</button>
												</div>
											</form>
										</div>
									</div>
								</div>
								<!--end::Card-->
							</div>
							<!--end::Container-->
						</div>
						<!--end::Entry-->
					</div>
					<!--end::Content-->
<?php
include('includes/footer-inner.php');
?>
