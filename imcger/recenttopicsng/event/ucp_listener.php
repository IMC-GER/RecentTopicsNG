<?php
/**
 *
 * Recent Topics NG. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2022, IMC, https://github.com/IMC-GER / LukeWCS, https://github.com/LukeWCS
 * @copyright (c) 2017, Sajaki, https://www.avathar.be
 * @copyright (c) 2015, PayBas
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 * Based on the original NV Recent Topics by Joas Schilling (nickvergessen)
 */

namespace imcger\recenttopicsng\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ucp_listener implements EventSubscriberInterface
{
	public function __construct
	(
		protected \phpbb\auth\auth $auth,
		protected \phpbb\request\request $request,
		protected \phpbb\template\template $template,
		protected \phpbb\user $user,
		protected \phpbb\language\language $language,
		protected \phpbb\db\driver\driver_interface $db,
		protected \imcger\recenttopicsng\controller\controller_common $ctrl_common,
	)
	{
	}

	public static function getSubscribedEvents(): array
	{
		return [
		'core.ucp_prefs_view_data'        	=> 'ucp_prefs_get_data',
		'core.ucp_prefs_view_update_data'	=> 'ucp_prefs_set_data',
		'core.ucp_register_register_after'	=> 'ucp_register_set_data'
		];
	}

	/**
	 * Set template vars. On submit store settings to user table.
	 */
	public function ucp_prefs_get_data(object $event): void
	{
		$location_ary = ['RTNG_TOP', 'RTNG_BOTTOM', 'RTNG_SIDE', 'RTNG_SEPARATE'];
		$user_rtng_location = $this->auth->acl_get('u_rtng_location') ? $this->request->variable('user_rtng_location', $this->user->data['user_rtng_location']) : $this->user->data['user_rtng_location'];
		$user_rtng_location = in_array($user_rtng_location, $location_ary) ? $user_rtng_location : 'RTNG_TOP';

		// Request the user option vars and add them to the data array
		$event['data'] = array_merge(
			$event['data'], [
				'user_rtng_enable'				 => $this->auth->acl_get('u_rtng_enable') ? $this->request->variable('user_rtng_enable', (bool) $this->user->data['user_rtng_enable']) : $this->user->data['user_rtng_enable'],
				'user_rtng_location'			 => $user_rtng_location,
				'user_rtng_sort_start_time'		 => $this->auth->acl_get('u_rtng_sort_start_time') ? $this->request->variable('user_rtng_sort_start_time', (bool) $this->user->data['user_rtng_sort_start_time']) : $this->user->data['user_rtng_sort_start_time'],
				'user_rtng_unread_only'			 => $this->auth->acl_get('u_rtng_unread_only') ? $this->request->variable('user_rtng_unread_only', (bool) $this->user->data['user_rtng_unread_only']) : $this->user->data['user_rtng_unread_only'],
				'user_rtng_disp_last_post'		 => $this->auth->acl_get('u_rtng_disp_last_post') ? $this->request->variable('user_rtng_disp_last_post', (bool) $this->user->data['user_rtng_disp_last_post']) : $this->user->data['user_rtng_disp_last_post'],
				'user_rtng_disp_first_unrd_post' => $this->auth->acl_get('u_rtng_disp_first_unrd_post') ? $this->request->variable('user_rtng_disp_first_unrd_post', (bool) $this->user->data['user_rtng_disp_first_unrd_post']) : $this->user->data['user_rtng_disp_first_unrd_post'],
				'user_rtng_index_topics_qty'	 => $this->auth->acl_get('u_rtng_index_topics_qty') ? max(1, min(999, $this->request->variable('user_rtng_index_topics_qty', (int) $this->user->data['user_rtng_index_topics_qty']))) : $this->user->data['user_rtng_index_topics_qty'],
				'user_rtng_index_page_qty'		 => $this->auth->acl_get('u_rtng_index_page_qty') ? max(1, min(999, $this->request->variable('user_rtng_index_page_qty', (int) $this->user->data['user_rtng_index_page_qty']))) : $this->user->data['user_rtng_index_page_qty'],
				'user_rtng_separate_topics_qty'	 => $this->auth->acl_get('u_rtng_separate_topics_qty') ? max(1, min(999, $this->request->variable('user_rtng_separate_topics_qty', (int) $this->user->data['user_rtng_separate_topics_qty']))) : $this->user->data['user_rtng_separate_topics_qty'],
				'user_rtng_separate_page_qty'	 => $this->auth->acl_get('u_rtng_separate_page_qty') ? max(1, min(999, $this->request->variable('user_rtng_separate_page_qty', (int) $this->user->data['user_rtng_separate_page_qty']))) : $this->user->data['user_rtng_separate_page_qty'],
			]
		);

		// Output the data vars to the template (except on form submit)
		if (!$event['submit'])
		{
			$template_vars = $this->ctrl_common->get_user_set_template_vars($this->user->data['user_id'], $event['data']);

			if (isset($template_vars['S_RTNG_SHOW']))
			{
				$this->language->add_lang('info_acp_rtng', 'imcger/recenttopicsng');
				$this->template->assign_vars($template_vars);
			}
		}
	}

	/**
	 * Update the UCP settings in the user table when submitting the form.
	 */
	public function ucp_prefs_set_data(object $event): void
	{
		$event['sql_ary'] = array_merge(
			$event['sql_ary'], [
				'user_rtng_enable'			 	 => $event['data']['user_rtng_enable'],
				'user_rtng_location'		 	 => $event['data']['user_rtng_location'],
				'user_rtng_sort_start_time'	 	 => $event['data']['user_rtng_sort_start_time'],
				'user_rtng_unread_only'		 	 => $event['data']['user_rtng_unread_only'],
				'user_rtng_disp_last_post'		 => $event['data']['user_rtng_disp_last_post'],
				'user_rtng_disp_first_unrd_post' => $event['data']['user_rtng_disp_first_unrd_post'],
				'user_rtng_index_topics_qty'	 => $event['data']['user_rtng_index_topics_qty'],
				'user_rtng_index_page_qty'		 => $event['data']['user_rtng_index_page_qty'],
				'user_rtng_separate_topics_qty'	 => $event['data']['user_rtng_separate_topics_qty'],
				'user_rtng_separate_page_qty'	 => $event['data']['user_rtng_separate_page_qty'],
			]
		);
	}

	/**
	 * After registering a new user, transfer the default values to their settings.
	 */
	public function ucp_register_set_data(object $event): void
	{
		// Read guest account settings as default
		$user_data = $this->ctrl_common->get_rtng_user_data(ANONYMOUS);

		$sql = 'UPDATE ' . USERS_TABLE . '
                SET ' . $this->db->sql_build_array('UPDATE', $user_data) . '
                WHERE user_id = ' . (int) $event['user_id'];

		$this->db->sql_query($sql);
	}
}
