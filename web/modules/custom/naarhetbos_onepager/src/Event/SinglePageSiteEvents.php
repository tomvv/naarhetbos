<?php

namespace Drupal\onepager\Event;

/**
 * Class OnePagerEvents.
 *
 * @package Drupal\onepager\Event
 */
final class OnePagerEvents {

  // 'ONEPAGER_ALTER_OUTPUT' occurs after single page item is rendered
  // but before it is added to de render array of items.
  const ONEPAGER_ALTER_OUTPUT = 'onepager.alter_output';

}
