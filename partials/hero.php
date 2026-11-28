<div id="inicio" data-scroll-index="0">
	<!-- Kenburns SlideShow Hero -->
	<aside class="kenburns-section<?= !$heroIsSlideshow ? ' cn-hero-static' : '' ?>" id="kenburnsSliderContainer" data-overlay-dark="6"<?php if (!$heroIsSlideshow): ?> style="background-image:url('<?= e($heroSlides[0]['src']) ?>')"<?php endif; ?>>
		<div class="kenburns-inner h-100">
			<div class="v-middle">
				<div class="container">
					<div class="row justify-content-center align-items-center">
						<div class="col-lg-8 col-md-12 text-center">
							<?php if ($hero['badge'] !== ''): ?><h5><?= e($hero['badge']) ?></h5><?php endif; ?>
							<h3><?= e($hero['title']) ?><?php if ($hero['subtitle'] !== ''): ?><br><span><?= e($hero['subtitle']) ?></span><?php endif; ?></h3>
							<div class="cn-hero-actions">
								<a href="#equipos" class="button-3" data-open-register>Inscríbete<span></span></a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</aside>
</div>
