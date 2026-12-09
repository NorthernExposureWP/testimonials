<?php

namespace NorthernExposure\Testimonials;

/**
 * Handles plugin deactivation.
 */
final class Deactivator
{
	/**
	 * Run deactivation tasks.
	 */
	public static function deactivate(): void
	{
		flush_rewrite_rules();
	}
}
