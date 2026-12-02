<?php

class Solution
{

    /**
     * @param Integer[] $nums
     * @return Integer
     */
    function findMaxK($nums)
    {
        $set = array_flip($nums);
        $max = -1;

        foreach ($nums as $num) {
            if ($num > 0 && array_key_exists(-$num, $set)) {
                $max = max($max, $num);
            }
        }

        return $max;
    }
}