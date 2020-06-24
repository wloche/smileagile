#!/usr/bin/python

import sys, getopt
import yaml

def usage():
    print('Usage: yaml_update --composer_file=<composer.json> --eb_config_file=<config.yml> --deploy_version=<0.36.0>')

def update_composer(eb_config_file, deploy_version):
   if eb_config_file == '' and deploy_version == '':
      return
   elif eb_config_file != '' and deploy_version != '':
      print('Updating ' + eb_config_file)
   else:
      print("Options eb_config_file and deploy_version are going together")
      usage()
      sys.exit(2)

   print('eb_config_file is ', eb_config_file)
   print('deploy_version file is ', deploy_version)

   with open(eb_config_file) as f:
       eb_config = yaml.load(f, Loader=yaml.FullLoader)

   eb_config["deploy"]["artifact"] = "/home/will/happy_zips/team_happiness-" + deploy_version + ".zip"

   with open(eb_config_file, "w") as f:
       yaml.dump(eb_config, f)


def main(argv):
   composer_file = ''
   eb_config_file = ''
   deploy_version = ''

   try:
      opts, args = getopt.getopt(argv,"hV",["composer_file=","eb_config_file=","version","deploy_version="])
   except getopt.GetoptError as err:
      print(err)
      usage()
      sys.exit(2)
   for opt, arg in opts:
      if opt == '-h':
         usage()
         sys.exit()
      elif opt in ('-V', "--version"):
         print('yaml_update version 0.36.0')
         sys.exit()
      elif opt == '--composer_file':
         composer_file = arg
      elif opt == '--eb_config_file':
         eb_config_file = arg
      elif opt == '--deploy_version':
         deploy_version = arg

#     print('composer_file is ', composer_file)
#     print('eb_config_file file is ', eb_config_file)
#     print('deploy_version file is ', deploy_version)


   update_composer(eb_config_file, deploy_version)

if __name__ == "__main__":
   main(sys.argv[1:])
