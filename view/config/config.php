<?php echo template::formOpen('bibliothequeConfig'); ?>
<div class="row">
	<div class="col1">
		<?php echo template::button('bibliothequeConfigBack', [
			'class' => 'buttonGrey',
			'href' => helper::baseUrl() . 'page/edit/' . $this->getUrl(0) . '/' . self::$siteContent,
			'value' => template::ico('left')
		]); ?>
	</div>
	<div class="col2 offset8">
		<?php echo template::submit('bibliothequeConfigSave', [
			'value' => template::ico('check'),
			'class' => 'buttonGreen',
			'help'  => 'Enregistrer'
		]); ?>
	</div>
	<div class="col1">
		<?php echo template::button('bibliothequeDiag', [
			'href' => helper::baseUrl() . $this->getUrl(0) . '/diag',
			'value' => template::ico('info'),
			'help'  => 'Diagnostic'
		]); ?>
	</div>
</div>

<div class="row">
	<div class="col6">
		<?php echo template::text('bibliothequeSourceDir', [
			'label' => 'Dossier source (dans site/file/source/)',
			'value' => $this->getData(['module', $this->getUrl(0), 'config', 'sourceDir'])
		]); ?>
	</div>
	<div class="col3">
		<?php echo template::checkbox('bibliothequeIncludeSubdirs', true, 'Inclure les sous-dossiers', [
			'checked' => (bool)$this->getData(['module', $this->getUrl(0), 'config', 'includeSubdirs'])
		]); ?>
	</div>
	<div class="col3">
		<?php echo template::checkbox('bibliothequeSafeMarkdown', true, 'Markdown en mode safe', [
			'checked' => (bool)$this->getData(['module', $this->getUrl(0), 'config', 'safeMarkdown'])
		]); ?>
	</div>
</div>

<div class="row">
	<div class="col3">
		<?php echo template::checkbox('bibliothequeCbzCacheImages', true, 'CBZ : cache images', [
			'checked' => (bool)$this->getData(['module', $this->getUrl(0), 'config', 'cbzCacheImages'])
		]); ?>
	</div>
	<div class="col3">
		<?php echo template::checkbox('bibliothequeEpubCacheChapters', true, 'EPUB : cache chapitres', [
			'checked' => (bool)$this->getData(['module', $this->getUrl(0), 'config', 'epubCacheChapters'])
		]); ?>
	</div>
	<div class="col6">
		<?php echo template::speech('Astuce : tes dossiers "bibliotheque" ou "bibliothequeS" peuvent rester tels quels. Le diagnostic te dit si ZipArchive est actif.'); ?>
	</div>
</div>
<?php echo template::formClose(); ?>

<div class="moduleVersion">Version n° <?php echo bibliotheque::VERSION; ?></div>
