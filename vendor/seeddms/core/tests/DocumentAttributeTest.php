<?php
/**
 * Implementation of the attribute tests
 *
 * PHP version 7
 *
 * @category  SeedDMS
 * @package   Tests
 * @author    Uwe Steinmann <uwe@steinmann.cx>
 * @copyright 2021 Uwe Steinmann
 * @license   http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @version   @package_version@
 * @link      https://www.seeddms.org
 */

use PHPUnit\Framework\SeedDmsTest;

/**
 * User test class
 *
 * @category  SeedDMS
 * @package   Tests
 * @author    Uwe Steinmann <uwe@steinmann.cx>
 * @copyright 2021 Uwe Steinmann
 * @license   http://opensource.org/licenses/gpl-2.0.php GNU General Public License
 * @version   Release: @package_version@
 * @link      https://www.seeddms.org
 */
class DocumentAttributeTest extends SeedDmsTest
{

    /**
     * Create a real sqlite database in memory
     *
     * @return void
     */
    protected function setUp(): void
    {
        self::$dbh = self::createInMemoryDatabase();
        switch(STORAGE) {
        case 'file':
            self::$contentdir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpunit-'.time();
            mkdir(self::$contentdir);
            $storage = new SeedDMS_Core_Storage_File(self::$contentdir);
            self::$dms = new SeedDMS_Core_DMS(self::$dbh, $storage);
            break;
        case '':
        case 'legacy':
            self::$contentdir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpunit-'.time();
            mkdir(self::$contentdir);
            self::$dms = new SeedDMS_Core_DMS(self::$dbh, self::$contentdir);
            break;
        default:
            $storage = (STORAGE."_storage_init")();
            self::$dms = new SeedDMS_Core_DMS(self::$dbh, $storage);
            break;
        }
        self::$dbversion = self::$dms->getDBVersion();
    }

    /**
     * Clean up at tear down
     *
     * @return void
     */
    protected function tearDown(): void
    {
        self::$dbh = null;
        if($storage = self::$dms->getStorage()) {
            $storage->deleteContentDir();
        } else {
            exec('rm -rf '.self::$contentdir);
        }
    }

    /**
     * Test method getName() and setName()
     *
     * This method uses a real in memory sqlite3 database.
     *
     * @return void
     */
    public function testSetAttribute()
    {
        $rootfolder = self::$dms->getRootFolder();
        $user = self::$dms->getUser(1);
        /* Add a new document */
        $document1 = self::createDocument($rootfolder, $user, 'Document 1');
        /* Get the document with id 1, which must be 'Document 1' */
        $document1 = SeedDMS_Core_Document::getInstance(1, self::$dms);
        $this->assertIsObject($document1);
        $this->assertTrue($document1->isType('document'));
        /* Add a second document */
        $document2 = self::createDocument($rootfolder, $user, 'Document 1');
        /* Get the document with id 1, which must be 'Document 1' */
        $document2 = SeedDMS_Core_Document::getInstance(2, self::$dms);
        $this->assertIsObject($document2);
        $this->assertTrue($document2->isType('document'));
        /* Add new attribute definition */
        $attrdef = self::$dms->addAttributeDefinition('foo', SeedDMS_Core_AttributeDefinition::objtype_document, SeedDMS_Core_AttributeDefinition::type_string, 0, 0, 1, '|AAAA|BBBB|CCCC|DDDD');
        $this->assertIsObject($attrdef);
        $ret = $attrdef->validate('AAAA');
        $this->assertTrue($ret);
        $ret = $attrdef->validate('EEEE');
        $this->assertFalse($ret);

        $ret = $document1->setAttributeValue($attrdef, 'AAAA');
        $this->assertTrue($ret);
        $attrval = $document1->getAttributeValueAsString($attrdef);
        $this->assertEquals('AAAA', $attrval);
        /* Setting a value not part of the value set will not cause an error.
         * Run $attrdef->validate() before to check if a value is valid.
         */
        $ret = $document2->setAttributeValue($attrdef, 'EEEE');
        $this->assertTrue($ret);
        $ret = $attrdef->validate('EEEE');
        $this->assertFalse($ret);
        $ret = $attrdef->validate('BBBB');
        $this->assertTrue($ret);
        $attrval = $document2->getAttributeValueAsString($attrdef);
        $this->assertEquals('EEEE', $attrval);
        /* There should be 1 document with value 'EEEE' and 'AAAA' */
        $stats = $attrdef->getStatistics(0);
        //print_r($stats);
        $this->assertEquals($stats['frequencies']['document'][md5('AAAA')]['c'], 1);
        $this->assertEquals($stats['frequencies']['document'][md5('BBBB')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('CCCC')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('DDDD')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('EEEE')]['c'], 1);
        /* Replace the value of 'EEEE' by 'CCCC' */
        $ret = $attrdef->updateValue('EEEE', 'CCCC');
        $stats = $attrdef->getStatistics(0);
        $this->assertEquals($stats['frequencies']['document'][md5('AAAA')]['c'], 1);
        $this->assertEquals($stats['frequencies']['document'][md5('BBBB')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('CCCC')]['c'], 1);
        $this->assertEquals($stats['frequencies']['document'][md5('DDDD')]['c'], 0);
        /* Remove all occurences of 'CCCC'. There should be 1 */
        $ret = $attrdef->removeValue('CCCC');
        $this->assertTrue($ret);
        /* Remove all occurences of 'BBBB'. There should be 0 */
        $ret = $attrdef->removeValue('BBBB');
        $this->assertTrue($ret);
        $stats = $attrdef->getStatistics(0);
        //print_r($stats);
        /* 'EEEE' is not even present in the statistics because it is not part
         * of the values set.
         */
        $this->assertEquals($stats['frequencies']['document'][md5('AAAA')]['c'], 1);
        $this->assertEquals($stats['frequencies']['document'][md5('BBBB')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('CCCC')]['c'], 0);
        $this->assertEquals($stats['frequencies']['document'][md5('DDDD')]['c'], 0);
        $this->assertFalse(isset($stats['frequencies']['document'][md5('EEEE')]));

    }


}

/*
 * Local variables:
 * tab-width: 4
 * c-basic-offset: 4
 * indent-tabs-mode: s
 * End:
 * vim600: fdm=marker
 * vim: et sw=4 ts=4
 */
