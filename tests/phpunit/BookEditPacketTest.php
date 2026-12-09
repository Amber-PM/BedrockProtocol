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

final class BookEditPacketTest extends TestCase{

	/** @return iterable<string, array{int}> */
	public static function protocols() : iterable{
		yield 'byte pages' => [ProtocolInfo::PROTOCOL_1_21_50];
		yield 'varint pages' => [ProtocolInfo::PROTOCOL_1_26_0];
		yield 'current' => [ProtocolInfo::CURRENT_PROTOCOL];
	}

	private function packet(int $type, int $page, int $secondary = 0) : BookEditPacket{
		$packet = new BookEditPacket();
		$packet->type = $type;
		$packet->inventorySlot = 0;
		$packet->pageNumber = $page;
		$packet->secondaryPageNumber = $secondary;
		$packet->text = "text";
		$packet->photoName = "";
		return $packet;
	}

	private function roundTrip(BookEditPacket $packet, int $protocol) : BookEditPacket{
		$writer = new ByteBufferWriter();
		$packet->encode($writer, $protocol);
		$decoded = new BookEditPacket();
		$decoded->decode(new ByteBufferReader($writer->getData()), $protocol);
		return $decoded;
	}

	/**
	 * @dataProvider protocols
	 */
	#[DataProvider('protocols')]
	public function testPagesSurviveARoundTrip(int $protocol) : void{
		foreach([BookEditPacket::TYPE_REPLACE_PAGE, BookEditPacket::TYPE_ADD_PAGE, BookEditPacket::TYPE_DELETE_PAGE] as $type){
			foreach([0, 3, 49] as $page){
				self::assertSame($page, $this->roundTrip($this->packet($type, $page), $protocol)->pageNumber);
			}
		}

		$swapped = $this->roundTrip($this->packet(BookEditPacket::TYPE_SWAP_PAGES, 2, 7), $protocol);
		self::assertSame(2, $swapped->pageNumber);
		self::assertSame(7, $swapped->secondaryPageNumber);
	}

	/**
	 * @dataProvider protocols
	 */
	#[DataProvider('protocols')]
	public function testEncodeRejectsPagesOutOfRange(int $protocol) : void{
		foreach([-1, 50, 100000] as $page){
			try{
				$this->roundTrip($this->packet(BookEditPacket::TYPE_DELETE_PAGE, $page), $protocol);
				self::fail("Page $page was accepted");
			}catch(\InvalidArgumentException){
				self::addToAssertionCount(1);
			}
		}
	}

	public function testDecodeRejectsPagesOutOfRange() : void{
		foreach([ProtocolInfo::PROTOCOL_1_26_0, ProtocolInfo::CURRENT_PROTOCOL] as $protocol){
			foreach([-7, 50, 100000] as $page){
				$writer = new ByteBufferWriter();
				VarInt::writeSignedInt($writer, 0);
				VarInt::writeUnsignedInt($writer, BookEditPacket::TYPE_DELETE_PAGE);
				VarInt::writeSignedInt($writer, $page);

				$packet = new BookEditPacket();
				try{
					$packet->decode(new ByteBufferReader($this->withHeader($writer->getData())), $protocol);
					self::fail("Page $page was accepted");
				}catch(PacketDecodeException){
					self::addToAssertionCount(1);
				}
			}
		}
	}

	private function withHeader(string $payload) : string{
		$writer = new ByteBufferWriter();
		VarInt::writeUnsignedInt($writer, BookEditPacket::NETWORK_ID);
		return $writer->getData() . $payload;
	}
}