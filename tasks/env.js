import dotenv from 'dotenv';
import yargs from 'yargs';
import { hideBin } from 'yargs/helpers';

dotenv.config();

const argv = yargs(hideBin(process.argv)).argv;

if (argv.prod) {
	process.env.NODE_ENV = 'production';
}
