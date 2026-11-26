<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract;

use Psr\Http\Server\RequestHandlerInterface;

/**
 * Handles requests with the HTTP handlers of the current portal node from inside the portal.
 */
interface HttpKernelInterface extends RequestHandlerInterface
{
}
