# ProjectSampleSeeder Verification
- Verified on Docker (`erp_core`): `optimize:clear`, `migrate:fresh --seed`, `db:seed --class=Modules\Project\Database\Seeders\ProjectSampleSeeder` -> DONE
- `prj_projects`: `PRJ-DEMO-01` = 1
- `prj_tasks`: 2
- `prj_task_dependencies`: 1 (`task_id=2`, `depends_on_task_id=1`, `cycle_count=0`)
