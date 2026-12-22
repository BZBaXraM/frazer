<table class="table">
	<thead>
		<tr>
			<th colspan="2">
				Заявка с сайта <a href="{$_modx->config.site_url}">{$_modx->config.site_name}</a>
				<p>Отправлена со страницы <a href="{$id | url}">{$pagetitle}</a></p>
			</th>
		</tr>
	</thead>
	<tbody>
		
		{if $name}
			<tr>
				<td>Имя</td>
				<td>{$name}</td>
			</tr>
		{/if}
		
		{if $phone}
			<tr>
				<td>Телефон или email</td>
				<td>{$phone}</td>
			</tr>
		{/if}
		
		{if $email}
			<tr>
				<td>Email</td>
				<td>{$email}</td>
			</tr>
		{/if}
		
		{if $message}
			<tr>
				<td>Сообщение</td>
				<td>{$message}</td>
			</tr>
		{/if}
	</tbody>
</table>