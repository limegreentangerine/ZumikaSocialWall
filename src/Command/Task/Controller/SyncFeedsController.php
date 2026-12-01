<?php

namespace ZumikaSocialWall\Command\Task\Controller;

use Concrete\Core\Command\Batch\Batch;
use Concrete\Core\Command\Task\TaskInterface;
use ZumikaSocialWall\Command\SyncFeedsCommand;
use Concrete\Core\Command\Task\Input\InputInterface;
use Concrete\Core\Command\Task\Controller\AbstractController;
use Concrete\Core\Command\Task\Runner\{BatchProcessTaskRunner, TaskRunnerInterface};

class SyncFeedsController extends AbstractController
{
    public function getName(): string
    {
        return t('Sync Zumika feeds');
    }

    public function getDescription(): string
    {
        return t('Copies the workspace\'s feeds, sources and approved posts from Zumika for the social wall block.');
    }

    public function getTaskRunner(TaskInterface $task, InputInterface $input): TaskRunnerInterface
    {
        set_time_limit(0);
        $batch = new Batch();
        $batch->add(new SyncFeedsCommand());

        return new BatchProcessTaskRunner($task, $batch, $input, t('Syncing feeds from Zumika'));
    }
}
