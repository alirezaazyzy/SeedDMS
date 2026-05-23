<?php
namespace Seeddms\Console\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;


use Seeddms\Seeddms\Settings;
use Seeddms\Seeddms\Translator;
use SeedDMS_Core_File;
use SeedDMS_View_Common;
use SeedDMS_Extension_Mgr;
use Log_file;

class CheckextensionCommand extends Command
{
    protected $settings;

    protected $logger;

    protected $translator;

    protected $extmgr;

    public function __construct(Settings $settings, Log_file $logger, Translator $translator, SeedDMS_Extension_Mgr|null $extmgr)
    {
        $this->settings = $settings;
        $this->logger = $logger;
        $this->translator = $translator;
        $this->extmgr = $extmgr;
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName('ext:check')
            ->setDescription('Check extensions')
            ->setHelp('Checks all installed extensions for completeness and dependencies.')
        ;
    }
 
    protected function execute(InputInterface $input, OutputInterface $output) : int
    {
        $settings = $this->settings;
        $logger = $this->logger;
        $translator = $this->translator;
        $extmgr = $this->extmgr;

        $output->writeln("<comment>Using configuration from '".$settings->_configFilePath."'.</comment>", OutputInterface::VERBOSITY_VERBOSE);

        $extconfs = $extmgr->getExtensionConfiguration();
        foreach ($extconfs as $extname=>$extconf) {
            if($extmgr->checkExtensionByDir($extname)) {
                $output->writeln(sprintf("<info>%s</info>", $extname));
            } else {
                $output->writeln(sprintf("<error>%s</error>", $extname));
                $errmsgs = $extmgr->getErrorMsgs();
                foreach($errmsgs as $errmsg) {
                  $output->writeln(sprintf("<comment>%s</comment>", $errmsg));
                }
            }
        }
        return Command::SUCCESS;
    }
}

// vim: ts=4 sw=4 expandtab
