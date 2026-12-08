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
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use pocketmine\network\mcpe\protocol\types\sound\AudioContentPlaybackType;
use function strlen;
use function substr;

final class ClientboundPlayAudioContentPacketTest extends TestCase{

	/** @return iterable<string, array{int, string}> */
	public static function playbackTypeEncodings() : iterable{
		yield '26.60 sends the type as a byte' => [ProtocolInfo::PROTOCOL_1_26_60, "\x01"];
		yield '26.70 sends the type as a string' => [ProtocolInfo::PROTOCOL_1_26_70, "\x05sound"];
	}

	/**
	 * @dataProvider playbackTypeEncodings
	 */
	#[DataProvider('playbackTypeEncodings')]
	public function testPlaySoundPayloadFollowsThePlaybackType(int $protocolId, string $encodedType) : void{
		$playSound = PlaySoundPacket::create("random.click", 1.0, 64.0, -1.0, 0.5, 1.5, 2, null);
		$packet = ClientboundPlayAudioContentPacket::create("meta", "content", AudioContentPlaybackType::SOUND, $playSound);

		$writer = new ByteBufferWriter();
		$packet->encode($writer, $protocolId);

		$soundWriter = new ByteBufferWriter();
		$playSound->encode($soundWriter, $protocolId);
		$headerWriter = new ByteBufferWriter();
		VarInt::writeUnsignedInt($headerWriter, PlaySoundPacket::NETWORK_ID);
		$soundPayload = substr($soundWriter->getData(), strlen($headerWriter->getData()));

		$expected = new ByteBufferWriter();
		VarInt::writeUnsignedInt($expected, ClientboundPlayAudioContentPacket::NETWORK_ID);
		CommonTypes::putString($expected, "meta");
		CommonTypes::putString($expected, "content");
		$expected->writeByteArray($encodedType . $soundPayload);
		self::assertSame($expected->getData(), $writer->getData());

		$reader = new ByteBufferReader($writer->getData());
		$decoded = new ClientboundPlayAudioContentPacket();
		$decoded->decode($reader, $protocolId);
		self::assertSame(0, $reader->getUnreadLength());
		self::assertSame(AudioContentPlaybackType::SOUND, $decoded->getPlaybackType());
		self::assertSame("random.click", $decoded->getPlaySound()->soundName);
	}
}
