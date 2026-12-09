<?php

/*
 * This file is part of BedrockProtocol.
 * Copyright (C) 2014-2022 PocketMine Team <https://github.com/pmmp/BedrockProtocol>
 *
 * BedrockProtocol is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */


declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\LE;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags;
use function str_repeat;

final class ServerboundListLimitsTest extends TestCase{

	private const PROTOCOL = ProtocolInfo::PROTOCOL_1_26_50;

	private function listPacket(int $count, string $element = "") : ByteBufferReader{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, $count);
		return new ByteBufferReader($writer->getData() . str_repeat($element, $count));
	}

	public function testReadListAcceptsTheMaximumAndRejectsMore() : void{
		$read = static fn(ByteBufferReader $in) : int => VarInt::readUnsignedInt($in);

		self::assertCount(3, CommonTypes::readList($this->listPacket(3, "\x01"), $read, 3));

		$this->expectException(PacketDecodeException::class);
		CommonTypes::readList($this->listPacket(4, "\x01"), $read, 3);
	}

	public function testReadListWithoutAMaximumStaysUnlimited() : void{
		self::assertCount(5000, CommonTypes::readList($this->listPacket(5000, "\x01"), static fn(ByteBufferReader $in) : int => VarInt::readUnsignedInt($in)));
	}

	public function testItemStackRequestPacketRejectsTooManyRequests() : void{
		$in = $this->listPacket(ListSizeLimits::ITEM_STACK_REQUEST_PACKET_REQUESTS + 1);
		$packet = new ItemStackRequestPacket();

		$this->expectException(PacketDecodeException::class);
		$packet->decode($this->withHeader($packet, $in), self::PROTOCOL);
	}

	public function testResourcePackResponseRejectsTooManyPackIds() : void{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, ResourcePackClientResponsePacket::STATUS_SEND_PACKS);
		CommonTypes::putString($writer, "downloading");
		VarInt::writeUnsignedInt($writer, ListSizeLimits::RESOURCE_PACK_CLIENT_RESPONSE_PACK_IDS + 1);
		$packet = new ResourcePackClientResponsePacket();

		$this->expectException(PacketDecodeException::class);
		$packet->decode($this->withHeader($packet, new ByteBufferReader($writer->getData())), ProtocolInfo::CURRENT_PROTOCOL);
	}

	/** @return iterable<string, array{int}> */
	public static function invalidFlags() : iterable{
		yield 'negative' => [-3];
		yield 'past the last flag' => [PlayerAuthInputFlags::NUMBER_OF_FLAGS];
		yield 'huge' => [100000];
	}

	/**
	 * @dataProvider invalidFlags
	 */
	#[DataProvider('invalidFlags')]
	public function testPlayerAuthInputRejectsFlagsOutOfRange(int $flag) : void{
		$writer = new ByteBufferWriter();
		LE::writeFloat($writer, 0.0);
		LE::writeFloat($writer, 0.0);
		CommonTypes::putVector3($writer, new Vector3(0, 0, 0));
		LE::writeFloat($writer, 0.0);
		LE::writeFloat($writer, 0.0);
		LE::writeFloat($writer, 0.0);
		VarInt::writeUnsignedInt($writer, 1);
		VarInt::writeSignedInt($writer, $flag);
		$packet = new PlayerAuthInputPacket();

		$this->expectException(PacketDecodeException::class);
		$packet->decode($this->withHeader($packet, new ByteBufferReader($writer->getData())), self::PROTOCOL);
	}

	private function withHeader(DataPacket $packet, ByteBufferReader $payload) : ByteBufferReader{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, $packet->pid());
		return new ByteBufferReader($writer->getData() . $payload->readByteArray($payload->getUnreadLength()));
	}
}