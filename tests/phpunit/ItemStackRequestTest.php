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

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use PHPUnit\Framework\TestCase;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\network\mcpe\protocol\PacketDecodeException;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use function str_repeat;

final class ItemStackRequestTest extends TestCase{

	private function roundTrip(string $filter) : ItemStackRequest{
		$writer = new ByteBufferWriter();
		(new ItemStackRequest(1, [], [$filter], 0))->write($writer, ProtocolInfo::CURRENT_PROTOCOL);
		return ItemStackRequest::read(new ByteBufferReader($writer->getData()), ProtocolInfo::CURRENT_PROTOCOL);
	}

	public function testFilterStringAtTheLimitIsAccepted() : void{
		self::assertSame([str_repeat("a", 1000)], $this->roundTrip(str_repeat("a", 1000))->getFilterStrings());
	}

	public function testLimitCountsCharactersNotBytes() : void{
		$filter = str_repeat("\u{e9}", 1000);

		self::assertSame([$filter], $this->roundTrip($filter)->getFilterStrings());
	}

	public function testFilterStringOverTheLimitIsRejected() : void{
		$this->expectException(PacketDecodeException::class);
		$this->roundTrip(str_repeat("a", 1001));
	}
}