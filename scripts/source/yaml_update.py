#!/usr/bin/env python3
#
# Update:
# - composer.json: Discard the 'require-dev' key (causing troubles in AWS deployments)
# - config.yml: Update the artifact to be deployed
#
# Interestingly, I haven't found the PHP library symfony/yaml...
# Well, I guess I wanted to give it a try with Python :D

import os
import sys, getopt
import yaml
import json

def usage():
    print('Usage: yaml_update --composer_file=<composer.json> --eb_config_file=<config.yml> --deploy_version=<0.36.0>')

def update_eb_config(eb_config_file, deploy_version):
   if eb_config_file == '' and deploy_version == '':
      return
   elif eb_config_file != '' and deploy_version != '':
      print('Updating ' + eb_config_file + ' to version ' + deploy_version)
   else:
      print("Options eb_config_file and deploy_version are going together")
      usage()
      sys.exit(2)

   with open(eb_config_file) as f:
       eb_config = yaml.load(f, Loader=yaml.FullLoader)

   # EB CLI uses the value as is (no '~' expansion, no project-root lookup): it must be an absolute path
   zip_folder = os.path.realpath(os.path.expanduser("~/happy_zips"))
   eb_config["deploy"]["artifact"] = os.path.join(zip_folder, "smileagile-" + deploy_version + ".zip")

   with open(eb_config_file, "w") as f:
       yaml.dump(eb_config, f)

def update_composer(composer_file):
   if composer_file == '':
      return

   print('Updating ' + composer_file)

   try:
      with open(composer_file) as f:
         composer = json.load(f)

      try:
         del composer["require-dev"]
      except:
         print("require-dev key is already removed")
         return

      with open(composer_file, "w") as f:
         json.dump(composer, f, sort_keys=True, indent=4)
   except FileNotFoundError:
      msg = "Can't find file {0}.".format(composer_file)
      print(msg)
      sys.exit(2)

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


   update_eb_config(eb_config_file, deploy_version)
   update_composer(composer_file)

if __name__ == "__main__":
   main(sys.argv[1:])
