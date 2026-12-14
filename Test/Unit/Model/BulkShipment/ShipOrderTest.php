<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingInventory\Test\Unit\Model\BulkShipment;

use Magento\Catalog\Model\Product\Type as ProductType;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Api\Data\ShipmentCreationArgumentsExtensionInterface;
use Magento\Sales\Api\Data\ShipmentCreationArgumentsExtensionInterfaceFactory;
use Magento\Sales\Api\Data\ShipmentCreationArgumentsInterface;
use Magento\Sales\Api\Data\ShipmentCreationArgumentsInterfaceFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\ShipOrderInterface;
use Netresearch\ShippingInventory\Model\BulkShipment\ShipOrder;
use Netresearch\ShippingInventory\Model\Inventory\SourceProvider;
use PHPUnit\Framework\TestCase;

class ShipOrderTest extends TestCase
{
    /**
     * PHP turns integer-like array keys into int. The SKU must still reach the source provider as string.
     */
    public function testNumericSkuIsPassedToSourceProviderAsString(): void
    {
        $orderId = 42;

        $orderItem = $this->createStub(OrderItemInterface::class);
        $orderItem->method('getIsVirtual')->willReturn(false);
        $orderItem->method('getParentItem')->willReturn(null);
        $orderItem->method('getProductType')->willReturn(ProductType::TYPE_SIMPLE);
        $orderItem->method('getSku')->willReturn('34601');
        $orderItem->method('getQtyOrdered')->willReturn(2.0);
        $orderItem->method('getQtyShipped')->willReturn(0.0);

        $order = $this->createStub(OrderInterface::class);
        $order->method('getItems')->willReturn([$orderItem]);

        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->with($orderId)->willReturn($order);

        $sourceProvider = $this->createMock(SourceProvider::class);
        $sourceProvider->expects(self::once())
            ->method('getSourcesForSku')
            ->with(self::identicalTo($orderId), self::identicalTo('34601'), self::identicalTo(2.0))
            ->willReturn(['default']);

        // source_code is an extension attribute of the inventory modules. Depending on the setup, the generated
        // interface declares its untyped accessors or none at all, so the stub must match both.
        $argumentsExtension = new class implements ShipmentCreationArgumentsExtensionInterface {
            private $sourceCode;

            public function getSourceCode()
            {
                return $this->sourceCode;
            }

            public function setSourceCode($sourceCode)
            {
                $this->sourceCode = $sourceCode;
                return $this;
            }
        };
        $arguments = $this->createStub(ShipmentCreationArgumentsInterface::class);
        $arguments->method('getExtensionAttributes')->willReturn($argumentsExtension);

        $shipOrder = $this->createMock(ShipOrderInterface::class);
        $shipOrder->expects(self::once())->method('execute')->willReturn(7);

        $subject = new ShipOrder(
            $orderRepository,
            $this->createStub(ShipmentCreationArgumentsInterfaceFactory::class),
            $this->createStub(ShipmentCreationArgumentsExtensionInterfaceFactory::class),
            $sourceProvider,
            $shipOrder
        );

        self::assertSame(7, $subject->execute($orderId, [], false, false, null, [], [], $arguments));
        self::assertSame('default', $argumentsExtension->getSourceCode());
    }
}
