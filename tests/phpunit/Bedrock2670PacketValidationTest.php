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
use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\MusicPlaybackFailureEntry;
use pocketmine\network\mcpe\protocol\types\MusicPlaybackState;
use function array_fill;
use function str_repeat;
use const PHP_INT_MIN;

final class Bedrock2670PacketValidationTest extends TestCase{
	private const PROTOCOL = ProtocolInfo::PROTOCOL_1_26_70;

	/** @return iterable<string, array{int, string, int, string}> */
	public static function invalidContainerMetadata() : iterable{
		yield 'zero session' => [0, "", 1, "session ID"];
		yield 'title exceeds 256 bytes' => [1, str_repeat("\xc3\xa9", 128) . "a", 1, "title"];
		yield 'no slots' => [1, "", 0, "slot count"];
		yield 'too many slots' => [1, "", 55, "slot count"];
	}

	/**
	 * @dataProvider invalidContainerMetadata
	 */
	#[DataProvider('invalidContainerMetadata')]
	public function testCreateRejectsInvalidContainerMetadata(int $sessionId, string $title, int $count, string $message) : void{
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage($message);
		VirtualContainerOpenPacket::create(1, $sessionId, $title, array_fill(0, $count, ItemStackWrapper::legacy(ItemStack::null())));
	}

	/**
	 * @dataProvider invalidContainerMetadata
	 */
	#[DataProvider('invalidContainerMetadata')]
	public function testDecodeRejectsInvalidContainerMetadata(int $sessionId, string $title, int $count, string $message) : void{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, VirtualContainerOpenPacket::NETWORK_ID);
		Byte::writeUnsigned($writer, 1);
		VarInt::writeUnsignedLong($writer, $sessionId);
		CommonTypes::putString($writer, $title);
		VarInt::writeUnsignedInt($writer, $count);

		$this->expectException(PacketDecodeException::class);
		$this->expectExceptionMessage($message);
		(new VirtualContainerOpenPacket())->decode(new ByteBufferReader($writer->getData()), self::PROTOCOL);
	}

	/** @return iterable<string, array{int}> */
	public static function invalidContainerIds() : iterable{
		yield 'negative' => [-1];
		yield 'oversized' => [256];
	}

	/**
	 * @dataProvider invalidContainerIds
	 */
	#[DataProvider('invalidContainerIds')]
	public function testContainerIdMustFitInAByte(int $containerId) : void{
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage("Container ID");
		VirtualContainerOpenPacket::create($containerId, 1, "", [ItemStackWrapper::legacy(ItemStack::null())]);
	}

	public function testContainerRoundTripsAtTheLimits() : void{
		$title = str_repeat("\xc3\xa9", 128);
		$slots = array_fill(0, 54, ItemStackWrapper::legacy(ItemStack::null()));
		$packet = VirtualContainerOpenPacket::create(255, PHP_INT_MIN, $title, $slots);
		$writer = new ByteBufferWriter();
		$packet->encode($writer, self::PROTOCOL);
		$reader = new ByteBufferReader($writer->getData());
		$decoded = new VirtualContainerOpenPacket();
		$decoded->decode($reader, self::PROTOCOL);

		self::assertSame(0, $reader->getUnreadLength());
		self::assertSame(255, $decoded->getContainerId());
		self::assertSame(PHP_INT_MIN, $decoded->getSessionId());
		self::assertSame($title, $decoded->getTitle());
		self::assertEquals($slots, $decoded->getSlots());
	}

	public function testCreateRejectsTooManyMusicFailures() : void{
		$entry = new MusicPlaybackFailureEntry(MusicPlaybackState::NOT_FOUND, "");
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage("Too many music playback failures");
		ClientboundMusicPlaybackFailurePacket::create(array_fill(0, 29, $entry));
	}

	public function testDecodeRejectsTooManyMusicFailuresBeforeReadingEntries() : void{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, ClientboundMusicPlaybackFailurePacket::NETWORK_ID);
		VarInt::writeUnsignedInt($writer, 29);

		$this->expectException(PacketDecodeException::class);
		$this->expectExceptionMessage("Too many music playback failures");
		(new ClientboundMusicPlaybackFailurePacket())->decode(new ByteBufferReader($writer->getData()), self::PROTOCOL);
	}

	public function testCreateRejectsAnOversizedMusicFailureDescription() : void{
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage("description exceeds");
		new MusicPlaybackFailureEntry(MusicPlaybackState::NOT_FOUND, str_repeat("x", 65537));
	}

	public function testDecodeRejectsAnOversizedMusicFailureDescriptionBeforeReadingIt() : void{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, ClientboundMusicPlaybackFailurePacket::NETWORK_ID);
		VarInt::writeUnsignedInt($writer, 1);
		CommonTypes::putString($writer, MusicPlaybackState::NOT_FOUND->value);
		VarInt::writeUnsignedInt($writer, 65537);

		$this->expectException(PacketDecodeException::class);
		$this->expectExceptionMessage("description exceeds");
		(new ClientboundMusicPlaybackFailurePacket())->decode(new ByteBufferReader($writer->getData()), self::PROTOCOL);
	}

	public function testMusicFailuresRoundTripAtTheLimits() : void{
		$entry = new MusicPlaybackFailureEntry(MusicPlaybackState::NOT_FOUND, "");
		$atLimit = new MusicPlaybackFailureEntry(MusicPlaybackState::NOT_FOUND, str_repeat("x", 65536));
		foreach([[], [$atLimit, ...array_fill(0, 27, $entry)]] as $failures){
			$writer = new ByteBufferWriter();
			ClientboundMusicPlaybackFailurePacket::create($failures)->encode($writer, self::PROTOCOL);
			$reader = new ByteBufferReader($writer->getData());
			$decoded = new ClientboundMusicPlaybackFailurePacket();
			$decoded->decode($reader, self::PROTOCOL);

			self::assertSame(0, $reader->getUnreadLength());
			self::assertEquals($failures, $decoded->getFailures());
		}
	}
}
