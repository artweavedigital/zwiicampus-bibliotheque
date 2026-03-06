<div class="row">
	<div class="col12">
		<?php
		$rows = [];
		foreach (bibliotheque::$info as $k => $v) {
			$rows[] = [ $k, is_bool($v) ? ($v ? 'true' : 'false') : (string)$v ];
		}
		echo template::table([3,9], $rows, ['Clé', 'Valeur']);
		?>
	</div>
</div>
<div class="moduleVersion">Version n° <?php echo bibliotheque::VERSION; ?></div>
