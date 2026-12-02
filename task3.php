<?php

class Solution
{

    /**
     * @param Integer[] $nums1
     * @param Integer[] $nums2
     * @return Integer[]
     */
    function intersection($nums1, $nums2)
    {
        $set = array_flip($nums1);
        $result = [];

        foreach ($nums2 as $num) {
            if (array_key_exists($num, $set)) {
                $result[] = $num;
                unset($set[$num]);
            }
        }

        return $result;
    }
}