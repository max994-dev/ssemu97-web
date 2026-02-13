<?php
require(__DIR__ . "/../../config.php");
include_once(BASE_PATH . "/app/core/functions.php");
language();

?>
<table class="table table-dark" border="0" cellspacing="2" cellpadding="2">
	<tr>
		<td>#</td>
		<td><?= text_guild_name ?></td>
		<td><?= text_gmaster ?></td>
		<td><?= text_score ?></td>
	</tr>
	<?php

	$query = mssql_query("SELECT TOP 1000 [G_Name],[G_Score],[G_Master] FROM [Guild] ORDER BY g_score DESC");

	$i = 0;

	while ($guild = mssql_fetch_assoc($query)) {
		$i++;

		?>
		<tr>
			<td><?= $i ?></td>
			<td><?= $guild['G_Name'] ?></td>
			<td><?= $guild['G_Master'] ?></td>
			<td><?= intval($guild['G_Score']) ?></td>
		</tr>
		<?php
	}
	?>
</table>