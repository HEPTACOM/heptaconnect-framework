<?php

declare(strict_types=1);

use Heptacom\HeptaConnect\Portal\Base\Builder\FlowComponent;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\FirstEntity;
use Heptacom\HeptaConnect\Portal\Base\Test\Fixture\SecondEntity;

FlowComponent::explorer(FirstEntity::class);
FlowComponent::explorer(SecondEntity::class)->priority(5);
FlowComponent::emitter(FirstEntity::class);
FlowComponent::emitter(SecondEntity::class)->priority(5);
FlowComponent::receiver(FirstEntity::class);
FlowComponent::receiver(SecondEntity::class)->priority(5);
FlowComponent::statusReporter('file-default');
FlowComponent::statusReporter('file-prioritized')->priority(5);
FlowComponent::httpHandler('file/default');
FlowComponent::httpHandler('file/prioritized')->priority(5);
