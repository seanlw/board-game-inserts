<?php

namespace App\Services\Bgg;

/**
 * BGG accepted the request but is still preparing the data (HTTP 202). Ask again in a
 * little while; collections and GeekLists are both served this way.
 */
class BggQueuedException extends BggException {}
